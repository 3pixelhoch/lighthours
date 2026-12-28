<?php
/**
 * GET /api/geocode.php?q=&lang=
 *
 * Ortssuche. Läuft über den Server, damit die IP-Adresse der Besucher
 * den Kartendienst nicht erreicht.
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/lh-next/engine/bootstrap.php';

use LightHours\Geocoder;

header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
$q    = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$lang = is_string($_GET['lang'] ?? null) && preg_match('/^[a-z]{2}$/D', $_GET['lang'])
    ? $_GET['lang'] : LH_DEFAULT_LANG;

// Land für die Gewichtung: ausdrücklich übergeben oder aus dem Browser abgeleitet
$country = is_string($_GET['country'] ?? null) ? $_GET['country'] : '';
if (!preg_match('/^[A-Za-z]{2}$/', $country)) {
    $country = LightHours\preferred_country();
}

if (mb_strlen($q) < 2) {
    LightHours\json_error('Suchbegriff zu kurz.', 422);
}

try {
    $results = Geocoder::search(mb_substr($q, 0, 200), $lang, 6, $country);
} catch (\RuntimeException $e) {
    // Fehlende Einrichtung ist kein vorübergehender Ausfall – eigener Status,
    // damit die Oberfläche den Unterschied zeigen kann.
    if ($e->getCode() === 429) {
        header('Retry-After: 2');
        LightHours\json_error('Bitte versuche die Ortssuche gleich noch einmal.', 429);
    }
    $setup = $e->getCode() === Geocoder::ERROR_NOT_CONFIGURED;
    LightHours\json_response(
        ['error' => 'Die Ortssuche ist gerade nicht verfügbar.', 'setup' => $setup],
        $setup ? 503 : 502
    );
}

LightHours\json_response(['query' => $q, 'country' => $country, 'results' => $results]);
