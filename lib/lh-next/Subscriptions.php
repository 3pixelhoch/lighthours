<?php
declare(strict_types=1);

namespace LightHoursSite;

use DateTimeImmutable;
use DateTimeZone;
use LightHours\LightPhases;
use PDO;
use RuntimeException;

final class SubscriptionError extends RuntimeException {}

/** Independent of the original calendar URLs and of the anonymous usage counters. */
final class Subscriptions
{
    private PDO $db;

    public static function local(): bool
    {
        return PHP_SAPI === 'cli-server'
            && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && preg_match('~^(?:localhost|127\.0\.0\.1|\[::1\])(?::[0-9]+)?$~iD', $_SERVER['HTTP_HOST'] ?? '')
            && (bool) getenv('LH_SUBSCRIPTIONS_SQLITE');
    }

    public static function enabled(): bool
    {
        return self::local() || (defined('LH_SUBSCRIPTIONS_CONFIG') && LH_SUBSCRIPTIONS_CONFIG !== ''
            && defined('LH_BASE_URL') && parse_url(LH_BASE_URL, PHP_URL_SCHEME) === 'https'
            && parse_url(LH_BASE_URL, PHP_URL_HOST));
    }

    public function __construct()
    {
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
        if (self::local()) {
            $path = getenv('LH_SUBSCRIPTIONS_SQLITE');
            $this->db = new PDO('sqlite:'.$path, null, null, $options);
            $this->db->exec('PRAGMA busy_timeout = 3000');
            $this->db->exec(file_get_contents(__DIR__.'/subscriptions.sql'));
            $columns = $this->db->query('PRAGMA table_info(lh_subscriptions)')->fetchAll(PDO::FETCH_COLUMN, 1);
            if (!in_array('last_fetch_utc', $columns, true)) {
                $this->db->exec('ALTER TABLE lh_subscriptions ADD COLUMN last_fetch_utc DATE NULL');
            }
            return;
        }
        if (!self::enabled() || !is_readable(LH_SUBSCRIPTIONS_CONFIG)) {
            throw new SubscriptionError('unavailable', 503);
        }
        $cfg = require LH_SUBSCRIPTIONS_CONFIG;
        if (!is_array($cfg) || !preg_match('/^[a-zA-Z0-9_]+$/D', $cfg['database'] ?? '')
            || empty($cfg['user']) || empty($cfg['password'])) {
            throw new SubscriptionError('unavailable', 503);
        }
        $this->db = new PDO('mysql:host=localhost;dbname='.$cfg['database'].';charset=utf8mb4',
            $cfg['user'], $cfg['password'], $options + [PDO::ATTR_EMULATE_PREPARES => false]);
    }

    private static function check(bool $valid): void
    {
        if (!$valid) throw new SubscriptionError('invalid', 422);
    }

    /** Accept exactly the planner's feed parameters. Freeze fixed dates when saving. */
    public static function validate(mixed $input): array
    {
        self::check(is_array($input));
        $keys = ['lat','lon','name','tz','lang','events','days','months','rolling','end','reminder','prep'];
        foreach ($input as $k => $v) self::check(in_array($k, $keys, true) && is_string($v));
        foreach (['lat'=>90, 'lon'=>180] as $k=>$max) {
            $v = $input[$k] ?? '';
            self::check(preg_match('/^-?[0-9]{1,3}(?:\.[0-9]{1,5})?$/D', $v) === 1 && abs((float)$v) <= $max);
        }
        self::check(isset($input['name']) && mb_strlen($input['name']) <= 120
            && !preg_match('/[\x00-\x1f\x7f]/', $input['name']));
        self::check(in_array($input['lang'] ?? '', ['de','en','es','fr','it','pt','nl','pl','ja'], true));
        self::check(in_array($input['tz'] ?? '', DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true));
        $tz = new DateTimeZone($input['tz']);
        self::check($tz->getTransitions(0, 1) !== false);
        $events = explode(',', $input['events'] ?? '');
        self::check(!array_diff($events, LightPhases::EVENTS) && count(array_unique($events)) === count($events));
        if (isset($input['days'])) {
            $days = explode(',', $input['days']);
            self::check(!array_diff($days, range(1,7)) && count($days) === count(array_unique($days)));
            sort($days);
            $input['days'] = implode(',', $days);
        }
        foreach (['reminder'=>['15','30','60'], 'prep'=>['60','120','180']] as $k=>$allowed) {
            self::check(!isset($input[$k]) || in_array($input[$k], $allowed, true));
        }
        if (isset($input['months'])) self::check(in_array($input['months'], ['1','3','6','12','24','36','60'], true));
        if (isset($input['rolling'])) {
            self::check($input['rolling'] === '1' && isset($input['months']) && !isset($input['end']));
        } else {
            $today = new DateTimeImmutable('today', $tz);
            $end = DateTimeImmutable::createFromFormat('!Y-m-d', $input['end'] ?? '', $tz);
            self::check($end && $end->format('Y-m-d') === $input['end'] && $end > $today && $end <= $today->modify('+60 months'));
            unset($input['months']);
        }
        ksort($input);
        return $input;
    }

    private static function key(mixed $key): string
    {
        if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key)) throw new SubscriptionError('unknown', 404);
        return $key;
    }

    // A feed with notes enabled can issue a revocable, settings-only link.
    // The database holds only its random generation and verification hash.
    private static function noteKey(string $read, string $generation): string
    {
        return hash_hmac('sha256', 'LightHours:note:'.$generation, $read);
    }

    private function lookup(string $column, string $hash): array
    {
        $q = $this->db->prepare("SELECT settings, revision FROM lh_subscriptions WHERE $column = ?");
        $q->execute([$hash]);
        $row = $q->fetch();
        if (!$row) throw new SubscriptionError('unknown', 404);
        $settings = json_decode($row['settings'], true, 8, JSON_THROW_ON_ERROR);
        $note = $settings['_note'] ?? null;
        unset($settings['_note']);
        return [$settings, (int)$row['revision'], $note];
    }

    public function read(mixed $key): array
    {
        $read = self::key($key);
        $ref = hash('sha256', $read);
        [$settings, $revision, $note] = $this->lookup('feed_hash', $ref);
        $link = $note ? $ref.'.'.self::noteKey($read, $note['generation']) : null;
        return [$settings, $revision, $link];
    }

    public function manage(array $body): array
    {
        $action = $body['action'] ?? null;
        self::check(in_array($action, ['create', 'load', 'save', 'delete'], true));
        $fromNote = array_key_exists('note', $body);
        if ($fromNote) {
            if (!in_array($action, ['load','save'], true) || array_key_exists('edit', $body)
                || array_key_exists('includeNote', $body) || !is_string($body['note'])
                || !preg_match('/^([a-f0-9]{64})\.([a-f0-9]{64})$/D', $body['note'], $parts)) {
                throw new SubscriptionError('unknown', 404);
            }
            $column = 'feed_hash';
            $id = $ref = $parts[1];
            [$settings, $revision, $note] = $this->lookup($column, $id);
            if (!$note || !hash_equals($note['check'], hash('sha256', $parts[2]))) {
                throw new SubscriptionError('unknown', 404);
            }
        } else {
            $edit = self::key($body['edit'] ?? null);
            $column = 'edit_hash';
            $id = hash('sha256', 'edit:'.$edit);
            $read = hash('sha256', 'read:'.$edit);
            $ref = hash('sha256', $read);
            self::check(!array_key_exists('includeNote', $body) || is_bool($body['includeNote']));
            if ($action === 'create') {
                $note = null;
                $revision = 1;
            } else {
                [$settings, $revision, $note] = $this->lookup($column, $id);
            }
        }

        $now = gmdate('Y-m-d H:i:s');
        if ($action === 'create' || $action === 'save') {
            $settings = self::validate($body['settings'] ?? null);
            if (!$fromNote && isset($body['includeNote'])) {
                if (!$body['includeNote']) {
                    $note = null;
                } elseif (!$note) {
                    $generation = bin2hex(random_bytes(16));
                    $note = ['generation'=>$generation, 'check'=>hash('sha256', self::noteKey($read, $generation))];
                }
            }
            $json = json_encode($settings + ($note ? ['_note'=>$note] : []), JSON_THROW_ON_ERROR);
        }
        if ($action === 'create') {
            try {
                $q = $this->db->prepare('INSERT INTO lh_subscriptions
                    (edit_hash, feed_hash, settings, revision, created_utc, changed_utc) VALUES (?, ?, ?, 1, ?, ?)');
                $q->execute([$id, $ref, $json, $now, $now]);
            } catch (\PDOException $error) {
                if ((string)$error->getCode() !== '23000') throw $error;
                // Retrying a lost response must preserve the original note link.
                [$previous, $revision, $storedNote] = $this->lookup($column, $id);
                if ($previous !== $settings || (bool)$storedNote !== (bool)$note) {
                    throw new SubscriptionError('conflict', 409);
                }
            }
        }
        if ($action === 'save' || $action === 'delete') {
            $rev = $body['revision'] ?? null;
            self::check(is_int($rev) && $rev >= 1);
            // Bind updates to the revision that was actually authorised above.
            if ($rev !== $revision) throw new SubscriptionError('conflict', 409);
            $where = " WHERE $column = ? AND revision = ?";
            if ($action === 'delete') {
                $q = $this->db->prepare('DELETE FROM lh_subscriptions'.$where);
                $q->execute([$id, $rev]);
            } else {
                $q = $this->db->prepare('UPDATE lh_subscriptions SET settings = ?, changed_utc = ?, revision = revision + 1'.$where);
                $q->execute([$json, $now, $id, $rev]);
            }
            if ($q->rowCount() !== 1) throw new SubscriptionError('conflict', 409);
            if ($action === 'delete') return ['deleted'=>true];
            $revision++;
        }
        $result = ['settings'=>$settings, 'revision'=>$revision, 'noteEnabled'=>(bool)$note, 'ref'=>$ref];
        if (!$fromNote) $result['read'] = $read;
        return $result;
    }

    public function recordFetch(string $read): void
    {
        $today = gmdate('Y-m-d');
        $q = $this->db->prepare('UPDATE lh_subscriptions SET last_fetch_utc = ?
            WHERE feed_hash = ? AND (last_fetch_utc IS NULL OR last_fetch_utc < ?)');
        $q->execute([$today, hash('sha256', $read), $today]);
    }
}
