<?php
declare(strict_types=1);

namespace LightHoursSite;
require_once __DIR__.'/UiLanguage.php';

/** Only called at the end of the installed planner and guide templates. */
final class Pageview
{
    public static function configured(): bool
    {
        return canonicalHost() !== '' && parse_url(LH_BASE_URL, PHP_URL_SCHEME) === 'https'
            && defined('LH_ANALYTICS_ENDPOINT') && filter_var(LH_ANALYTICS_ENDPOINT, FILTER_VALIDATE_URL)
            && parse_url(LH_ANALYTICS_ENDPOINT, PHP_URL_SCHEME) === 'https'
            && defined('LH_ANALYTICS_SITE_ID') && is_string(LH_ANALYTICS_SITE_ID)
            && preg_match('/^[a-zA-Z0-9_-]+$/D', LH_ANALYTICS_SITE_ID);
    }

    private static bool $scheduled = false;

    public static function eligible(array $server, array $cookies): bool
    {
        if (($server['REQUEST_METHOD'] ?? '') !== 'GET'
            || strtolower($server['HTTP_HOST'] ?? '') !== canonicalHost()
            || !in_array(explode('?', $server['REQUEST_URI'] ?? '', 2)[0], ['/', '/guide.php'], true)
            || isset($cookies['__Host-lh-optout'])
            || ($server['HTTP_DNT'] ?? '') === '1' || ($server['HTTP_SEC_GPC'] ?? '') === '1'
            || ($server['HTTP_SEC_FETCH_DEST'] ?? 'document') !== 'document'
            || isset($server['HTTP_X_REQUESTED_WITH']) || isset($server['HTTP_RANGE'])
            || isset($server['HTTP_NEXT_ROUTER_PREFETCH']) || isset($server['HTTP_RSC'])) {
            return false;
        }
        foreach (['HTTP_PURPOSE', 'HTTP_SEC_PURPOSE', 'HTTP_X_PURPOSE', 'HTTP_X_MOZ'] as $name) {
            if (preg_match('/prefetch|prerender|preview/i', $server[$name] ?? '')) return false;
        }
        $agent = trim($server['HTTP_USER_AGENT'] ?? '');
        return $agent !== '' && !preg_match(
            '~bot|spider|crawler|slurp|headless|curl/|wget/|python-requests|lighthouse|monitoring|whatsapp|facebookexternalhit|preview|uptime|bytespider|go-http-client~i',
            $agent
        );
    }

    public static function schedule(): void
    {
        if (self::$scheduled || getenv('LH_STAGING') === '1'
            || !self::configured() || !self::eligible($_SERVER, $_COOKIE)) return;

        self::$scheduled = true;
        register_shutdown_function(static function (): void {
            if (http_response_code() !== 200 || !function_exists('curl_init')) return;
            try {
                if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
                $client = curl_init(LH_ANALYTICS_ENDPOINT);
                if (!$client) return;
                // Static event and server headers only. Never copy request information.
                $payload = json_encode([
                    'site_id' => LH_ANALYTICS_SITE_ID,
                    'type' => 'pageview',
                    'hostname' => canonicalHost(),
                    'pathname' => '/gesamt',
                ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                if (!curl_setopt_array($client, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $payload,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
                    CURLOPT_USERAGENT => 'Website-Aufrufzaehler/1.0',
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_CONNECTTIMEOUT_MS => 550,
                    CURLOPT_TIMEOUT_MS => 1100,
                    CURLOPT_NOSIGNAL => true,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                ])) return;
                $response = curl_exec($client);
                if (curl_getinfo($client, CURLINFO_RESPONSE_CODE) !== 200
                    || (json_decode((string) $response, true)['success'] ?? false) !== true) {
                    error_log('LightHours: Aufrufmeldung fehlgeschlagen.');
                }
            } catch (\Throwable $error) {
                // A failed measurement must not interfere with page delivery.
            }
        });
    }
}
