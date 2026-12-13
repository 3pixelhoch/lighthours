<?php
/**
 * GET /api/times.php?lat=&lon=&date=&days=&tz=&events=&lang=
 *
 * Lichtzeiten für einen oder mehrere Tage als JSON.
 */

declare(strict_types=1);

require_once __DIR__ . '/../lib/lh-next/engine/bootstrap.php';

use LightHours\I18n;
use LightHours\LightPhases;
use LightHours\Timezone;
use LightHours\Sun;

[$lat, $lon] = LightHours\read_coords();

$events = LightHours\read_events($_GET['events'] ?? null);
$i18n   = new I18n((string) ($_GET['lang'] ?? LH_DEFAULT_LANG));

$tzId = (string) ($_GET['tz'] ?? '');
if (!Timezone::isValid($tzId)) {
    $tzId = Timezone::guess($lat, $lon);
}
$tz = new DateTimeZone($tzId);

$days = filter_var($_GET['days'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
$days = max(1, min(31, $days));

$dateRaw = (string) ($_GET['date'] ?? '');
if ($dateRaw !== '') {
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', $dateRaw, $tz);
    if ($from === false || $from->format('Y-m-d') !== $dateRaw) {
        LightHours\json_error('Ungültiges Datum. Erwartet wird JJJJ-MM-TT.', 422);
    }
} else {
    $from = new DateTimeImmutable('today', $tz);
}

$out = [];
for ($i = 0; $i < $days; $i++) {
    $day    = $from->modify("+{$i} day");
    $phases = [];

    foreach (LightPhases::forDay($day, $lat, $lon, $events, $tz) as $p) {
        $start = (new DateTimeImmutable('@' . $p['start']))->setTimezone($tz);
        $end   = (new DateTimeImmutable('@' . $p['end']))->setTimezone($tz);

        $phases[] = [
            'event'    => $p['event'],
            'label'    => $i18n->t('event.' . $p['event']),
            'start'    => $start->format('c'),
            'end'      => $end->format('c'),
            'start_local' => $start->format('H:i'),
            'end_local'   => $end->format('H:i'),
            'duration_minutes' => (int) round(($p['end'] - $p['start']) / 60),
        ];
    }

    $noon = $day->setTime(12, 0)->getTimestamp();
    $sunTimes = [];
    $sunInstants = [];
    foreach (['sunrise' => true, 'sunset' => false] as $key => $rising) {
        $timestamp = Sun::timeAtAltitude(-0.833, $rising, $noon, $lat, $lon, false);
        $sunInstants[$key] = $timestamp === null ? null : (new DateTimeImmutable('@' . $timestamp))->setTimezone($tz)->format('c');
        $sunTimes[$key] = $timestamp === null ? null : (new DateTimeImmutable('@' . $timestamp))->setTimezone($tz)->format('H:i');
    }
    $nextDay = $day->modify('+1 day');
    $ticks = [];
    foreach ([0, 6, 12, 18] as $hour) {
        $ticks[] = ['label' => sprintf('%02d', $hour), 'at' => $day->setTime($hour, 0)->format('c')];
    }
    $ticks[] = ['label' => '24', 'at' => $nextDay->format('c')];
    $out[] = ['date' => $day->format('Y-m-d'), 'phases' => $phases,
        'sunrise' => $sunTimes['sunrise'], 'sunset' => $sunTimes['sunset'],
        'sunrise_at' => $sunInstants['sunrise'], 'sunset_at' => $sunInstants['sunset'],
        'day_start' => $day->format('c'), 'day_end' => $nextDay->format('c'), 'ticks' => $ticks,
        'sun_visible_at_noon' => Sun::altitude($noon, $lat, $lon, false) > -0.833];
}

LightHours\json_response([
    'lat'      => $lat,
    'lon'      => $lon,
    'timezone' => $tzId,
    'days'     => $out,
]);
