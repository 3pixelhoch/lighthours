<?php
declare(strict_types=1);

use LightHours\I18n;
use LightHours\Ics;
use LightHours\Stats;
use LightHoursSite\Subscriptions;
use LightHoursSite\SubscriptionError;

ini_set('display_errors', '0');
require_once __DIR__.'/../lib/lh-next/engine/bootstrap.php';
require_once __DIR__.'/../lib/lh-next/Subscriptions.php';

/** Extend only event notes, preserving the existing calendar engine and alarm texts. */
function addNoteLinks(string $ics, string $locale, string $token): string
{
    $labels = [
        'de'=>'Abo bearbeiten · Link privat halten',
        'en'=>'Edit subscription · Keep this link private',
        'fr'=>'Modifier l’abonnement · Lien privé',
        'es'=>'Editar suscripción · Enlace privado',
        'it'=>'Modifica abbonamento · Link privato',
        'pt'=>'Editar assinatura · Link privado',
        'nl'=>'Abonnement bewerken · Privélink',
        'pl'=>'Edytuj subskrypcję · Link prywatny',
        'ja'=>'購読を編集 · リンクは共有しないでください',
    ];
    $base = Subscriptions::local() ? 'http://'.$_SERVER['HTTP_HOST']
        : rtrim(LH_BASE_URL, '/');
    $url = $base.'/?lang='.$locale.'#note='.$token;
    // Continue the existing DESCRIPTION with folded lines of at most 75 octets.
    $text = '\n\n'.$labels[$locale].'\n'.$url;
    $suffix = '';
    while ($text !== '') {
        $part = mb_strcut($text, 0, 74, 'UTF-8');
        $suffix .= "\r\n ".$part;
        $text = substr($text, strlen($part));
    }
    $inEvent = false;
    $inDescription = false;
    $lines = explode("\r\n", $ics);
    foreach ($lines as $i=>$line) {
        if ($inDescription && !str_starts_with($line, ' ')) {
            $lines[$i-1] .= $suffix;
            $inDescription = false;
        }
        if ($line === 'BEGIN:VEVENT') $inEvent = true;
        if ($line === 'BEGIN:VALARM' || $line === 'END:VEVENT') $inEvent = false;
        if ($inEvent && str_starts_with($line, 'DESCRIPTION:')) $inDescription = true;
    }
    return implode("\r\n", $lines);
}

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: no-referrer');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
try {
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true)) {
        header('Allow: GET, HEAD');
        throw new SubscriptionError('method', 405);
    }
    if (array_keys($_GET) !== ['id']) throw new SubscriptionError('unknown', 404);
    $subscriptions = new Subscriptions();
    [$s, $revision, $note] = $subscriptions->read($_GET['id']);
    $tz = new DateTimeZone($s['tz']);
    $start = new DateTimeImmutable('today', $tz);
    $end = isset($s['end']) ? new DateTimeImmutable($s['end'], $tz) : $start->modify('+'.$s['months'].' months');
    // After a fixed date the feed stays valid and empty. It can be extended with the same edit link.
    $ics = Ics::build((float)$s['lat'], (float)$s['lon'], $start, $end, explode(',', $s['events']),
        $tz, new I18n($s['lang']), isset($s['reminder']) ? (int)$s['reminder'] : null, $s['name'],
        LightHours\read_weekdays($s['days'] ?? null), isset($s['prep']) ? (int)$s['prep'] : null);
    $ics = str_replace("BEGIN:VEVENT\r\n", "BEGIN:VEVENT\r\nSEQUENCE:".($revision - 1)."\r\n", $ics);
    if ($note !== null) $ics = addNoteLinks($ics, $s['lang'], $note);
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Never fail a valid calendar response because recording the day failed.
        try {
            $subscriptions->recordFetch($_GET['id']);
        } catch (Throwable $e) {
            error_log('LightHours: could not record the last calendar fetch date.');
        }
    }
    if (LH_STATS_ENABLED && $_SERVER['REQUEST_METHOD'] === 'GET') {
        Stats::record('editable:'.hash('sha256', $_GET['id']));
    }
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="lighthours.ics"');
    header('Content-Length: '.strlen($ics));
    if ($_SERVER['REQUEST_METHOD'] === 'GET') echo $ics;
} catch (Throwable $e) {
    $status = $e instanceof SubscriptionError ? $e->getCode() : 503;
    http_response_code($status);
    if ($status === 503) header('Retry-After: 300');
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Calendar unavailable.';
}
