<?php
declare(strict_types=1);
namespace LightHoursSite;

const STYLE_VERSION = '18';

function canonicalHost(): string
{
    if (!defined('LH_BASE_URL') || !LH_BASE_URL) return '';
    return strtolower((string) parse_url(LH_BASE_URL, PHP_URL_HOST));
}

/** Only redirect recognized public content routes. Never rewrite a calendar address. */
function canonicalContent(string $path, string $language, bool $preview): void
{
    if ($preview || !in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET','HEAD'], true)) return;
    $host = strtolower($_SERVER['HTTP_HOST'] ?? '');
    $canonical = canonicalHost();
    if ($canonical === '' || !in_array($host, [$canonical, 'www.'.$canonical], true)) return;
    $requestPath = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
    $explicit = ($_GET['lang'] ?? null) === $language;
    if ($host === $canonical && $requestPath === '/'.$path && $explicit) return;
    $query = $_GET;
    $query['lang'] = $language;
    header('Vary: Accept-Language', false);
    header('Cache-Control: private, no-store');
    header('Location: '.rtrim(LH_BASE_URL, '/').'/'.$path.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986),
        true, $explicit ? 301 : 302);
    exit;
}

/** Normalize only public homepage aliases; feeds and other routes never pass here. */
function homepageRedirect(string $host, string $path, array $query, string $language): ?array
{
    $host = strtolower($host);
    $canonical = canonicalHost();
    if ($canonical === '' || !in_array($host, [$canonical, 'www.'.$canonical], true)
        || !in_array($path, ['/', '/index.php'], true)) return null;
    $explicit = isset($query['lang']) && is_string($query['lang']) && $query['lang'] === $language;
    if ($host === $canonical && $path === '/' && $explicit) return null;
    $query['lang'] = $language;
    return [
        'url' => rtrim(LH_BASE_URL, '/') . '/?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986),
        // Language negotiation must not be cached as a permanent destination.
        'status' => $explicit ? 301 : 302,
    ];
}

/** UI only: explicit selection, weighted browser preferences, then English. */
function chooseUiLanguage(?string $requested, string $acceptLanguage, array $available): string
{
    $normalize = static fn(string $tag): string => strtolower(explode('-', str_replace('_', '-', trim($tag)))[0]);
    if ($requested !== null && trim($requested) !== '') {
        $code = $normalize($requested);
        return in_array($code, $available, true) ? $code : 'en';
    }
    $preferences = [];
    foreach (explode(',', $acceptLanguage) as $position => $entry) {
        $parts = explode(';', trim($entry));
        if (!preg_match('/\A(?:[A-Za-z]{2,8}(?:-[A-Za-z0-9]{1,8})*|\*)\z/', $parts[0])) continue;
        $quality = 1.0;
        foreach (array_slice($parts, 1) as $parameter) {
            if (preg_match('/\Aq\s*=\s*(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)\z/i', trim($parameter), $match)) $quality = (float) $match[1];
            elseif (preg_match('/\Aq\s*=/i', trim($parameter))) $quality = 0;
        }
        $code = $normalize($parts[0]);
        if ($quality > 0 && in_array($code, $available, true)) $preferences[] = ['code'=>$code,'q'=>$quality,'position'=>$position];
    }
    usort($preferences, static fn(array $a,array $b): int => ($b['q'] <=> $a['q']) ?: ($a['position'] <=> $b['position']));
    return $preferences[0]['code'] ?? 'en';
}
