<?php
declare(strict_types=1);
namespace LightHoursSite;

/** Each guide has its own set of available translations. */
function plannerSitemap(string $base, array $languages, ?int $modified = null, array $guides = []): string
{
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $base = rtrim($base, '/');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
    foreach ($languages as $language) {
        $xml .= '  <url><loc>' . $escape($base . '/?lang=' . $language) . '</loc>';
        if ($modified !== null && $modified > 0) $xml .= '<lastmod>' . gmdate('Y-m-d', $modified) . '</lastmod>';
        foreach ($languages as $other) $xml .= '<xhtml:link rel="alternate" hreflang="' . $escape($other) . '" href="' . $escape($base . '/?lang=' . $other) . '"/>';
        $xml .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . $escape($base . '/?lang=en') . '"/></url>' . "\n";
    }
    foreach ($guides as $topic => $translations) {
        $url = static fn(string $lang): string => $escape($base . '/guide.php?topic=' . $topic . '&lang=' . $lang);
        foreach (array_keys($translations) as $language) {
            $xml .= '  <url><loc>' . $url($language) . '</loc>';
            foreach (array_keys($translations) as $other) {
                $xml .= '<xhtml:link rel="alternate" hreflang="' . $escape($other) . '" href="' . $url($other) . '"/>';
            }
            $xml .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . $url('en') . '"/></url>' . "\n";
        }
    }
    return $xml . '</urlset>' . "\n";
}
