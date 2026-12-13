<?php
declare(strict_types=1);
require_once __DIR__ . '/engine/bootstrap.php';
require_once __DIR__ . '/CalendarActivity.php';
require_once __DIR__ . '/UiLanguage.php';

$languages = ['de'=>'Deutsch','en'=>'English','fr'=>'Français','es'=>'Español','it'=>'Italiano','pt'=>'Português','pl'=>'Polski','nl'=>'Nederlands','ja'=>'日本語'];
$uiLanguage = \LightHoursSite\chooseUiLanguage(is_string($_GET['lang'] ?? null) ? $_GET['lang'] : null, (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), array_keys($languages));
$allUiMessages = json_decode((string) file_get_contents(__DIR__ . '/ui-catalog.json'), true, 512, JSON_THROW_ON_ERROR);
if (!isset($allUiMessages[$uiLanguage])) $uiLanguage = 'en';
$uiMessages = $allUiMessages[$uiLanguage];
function ui(string $message): string {
    global $uiMessages;
    return htmlspecialchars($uiMessages[$message] ?? $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function uiNumber(int $number): string {
    global $uiLanguage;
    return number_format($number, 0, ',', ['en'=>',','fr'=>"\u{202f}",'pl'=>"\u{00a0}",'ja'=>','][$uiLanguage] ?? '.');
}
function calendarCountLabel(int $count): string {
    global $uiLanguage;
    if ($uiLanguage !== 'pl') return ui('Aktive Kalender');
    $last = $count % 10; $lastTwo = $count % 100;
    return $count === 1 ? 'Aktywny kalendarz' : ($last >= 2 && $last <= 4 && ($lastTwo < 12 || $lastTwo > 14) ? 'Aktywne kalendarze' : 'Aktywnych kalendarzy');
}
$uiLocalHost = in_array(strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))[0]), ['127.0.0.1','localhost','['], true);
$uiNoIndex = $uiLocalHost || getenv('LH_STAGING') === '1';
$assetBase = 'assets/lh-next/';
$siteBase = \LightHours\base_url();
$activeCalendars = LH_STATS_ENABLED && LH_STATS_PUBLIC && LH_CACHE_DIR !== ''
    ? \LightHoursSite\activeCalendarsReadOnly(LH_CACHE_DIR . '/stats') : null;
if ($activeCalendars !== null && $activeCalendars < LH_STATS_MIN_DISPLAY) $activeCalendars = null;
$api = 'api/lh-';
$locales = ['de'=>'de-DE','en'=>'en-GB','fr'=>'fr-FR','es'=>'es-ES','it'=>'it-IT',
    'pt'=>'pt-BR','pl'=>'pl-PL','nl'=>'nl-NL','ja'=>'ja-JP'];
$uiRuntime = [
    'lang'=>$uiLanguage, 'locale'=>$locales[$uiLanguage], 'assetBase'=>$assetBase,
    'calendarEndpoint'=>'lh-calendar.php',
    'tokenMode'=>'query',
    'endpoints'=>['planning'=>$api.'planning.php', 'geocode'=>$api.'geocode.php', 'deviation'=>$api.'deviation.php']
];
$lat = isset($_GET['lat']) ? filter_var($_GET['lat'], FILTER_VALIDATE_FLOAT) : false;
$lon = isset($_GET['lon']) ? filter_var($_GET['lon'], FILTER_VALIDATE_FLOAT) : false;
if ($lat !== false && $lon !== false && abs($lat) <= 90 && abs($lon) <= 180) {
    $zone = is_string($_GET['tz'] ?? null) ? $_GET['tz'] : '';
    if (!\LightHours\Timezone::isValid($zone)) $zone = \LightHours\Timezone::guess((float) $lat, (float) $lon);
    $name = is_string($_GET['name'] ?? null) ? mb_substr($_GET['name'], 0, 120) : '';
    $uiRuntime['initialLocation'] = ['lat'=>(float)$lat,'lon'=>(float)$lon,'name'=>$name ?: sprintf('%.4f, %.4f',$lat,$lon),'timezone'=>$zone];
}
function languageUrl(string $language): string {
    $parameters = [];
    foreach (['lat','lon','name','tz'] as $key) if (is_string($_GET[$key] ?? null)) $parameters[$key] = $_GET[$key];
    $parameters['lang'] = $language;
    return '?' . http_build_query($parameters);
}
