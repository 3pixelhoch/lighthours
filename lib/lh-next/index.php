<?php
require_once __DIR__ . '/site.php';
require_once __DIR__ . '/Pageview.php';
if (!$uiNoIndex && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    $redirect = \LightHoursSite\homepageRedirect(
        (string) ($_SERVER['HTTP_HOST'] ?? ''),
        explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0],
        $_GET, $uiLanguage
    );
    if ($redirect !== null) {
        header('Vary: Accept-Language', false);
        header('Cache-Control: private, no-store');
        header('Location: ' . $redirect['url'], true, $redirect['status']);
        exit;
    }
}
$guides = require __DIR__ . '/guides.php';
$guideLang = $uiLanguage === 'de' ? 'de' : 'en';
$uiRuntime['shareBase'] = $siteBase . '/';
require_once __DIR__ . '/Subscriptions.php';
$editable = \LightHoursSite\Subscriptions::enabled();
if ($editable) {
    $uiRuntime['endpoints']['manage'] = $api.'subscriptions.php';
    $uiRuntime['endpoints']['feed'] = $api.'feed.php';
}
if ($uiNoIndex) header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: strict-origin');
header('X-Content-Type-Options: nosniff');
header('Vary: Accept-Language', false);
header('Cache-Control: private, no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https://tile.openstreetmap.org; style-src 'self' 'unsafe-inline'; script-src 'self'; worker-src 'self' blob:; font-src 'self'; connect-src 'self' https://tile.openstreetmap.org; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
?>
<!doctype html>
<html lang="<?= $uiLanguage ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="<?= $uiNoIndex ? 'noindex,nofollow,noarchive' : 'index,follow,max-image-preview:large' ?>">
<title><?= ui('seo.title') ?></title>
<meta name="description" content="<?= ui('seo.description') ?>">
<link rel="canonical" href="<?= htmlspecialchars($siteBase . '/?lang=' . $uiLanguage, ENT_QUOTES, 'UTF-8') ?>">
<?php foreach ($languages as $code => $_): ?><link rel="alternate" hreflang="<?= $code ?>" href="<?= htmlspecialchars($siteBase . '/?lang=' . $code, ENT_QUOTES, 'UTF-8') ?>"><?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= htmlspecialchars($siteBase . '/?lang=en', ENT_QUOTES, 'UTF-8') ?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="lighthours"><meta property="og:title" content="<?= ui('seo.title') ?>"><meta property="og:description" content="<?= ui('seo.description') ?>"><meta property="og:url" content="<?= htmlspecialchars($siteBase . '/?lang=' . $uiLanguage, ENT_QUOTES, 'UTF-8') ?>"><meta property="og:image" content="<?= htmlspecialchars($siteBase . '/assets/lh-next/social-' . $uiLanguage . '.jpg', ENT_QUOTES, 'UTF-8') ?>"><meta name="twitter:card" content="summary_large_image">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= ui('seo.title') ?>">
<meta property="og:locale" content="<?= str_replace('-', '_', $uiRuntime['locale']) ?>">
<script type="application/ld+json"><?= json_encode([
    '@context'=>'https://schema.org','@type'=>'WebApplication','name'=>'LightHours',
    'url'=>$siteBase.'/?lang='.$uiLanguage,'inLanguage'=>$uiLanguage,
    'description'=>$uiMessages['seo.description'],'applicationCategory'=>'PhotographyApplication',
    'operatingSystem'=>'Web','isAccessibleForFree'=>true,
    'offers'=>['@type'=>'Offer','price'=>'0','priceCurrency'=>'EUR']
], JSON_HEX_TAG|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) ?></script>
<?php if (\LightHoursSite\Pageview::configured()): ?><script defer src="<?= $assetBase ?>privacy.js?v=2"></script><?php endif; ?>
<link rel="icon" href="<?= $assetBase ?>favicon.svg" type="image/svg+xml">
<?php if ($uiLanguage !== 'ja'): ?><link rel="preload" href="<?= $assetBase ?>instrument-serif-italic.woff2" as="font" type="font/woff2" crossorigin><?php endif; ?>
<?php if ($uiLanguage === 'ja'): ?><link rel="preload" href="<?= $assetBase ?>noto-sans-jp-ui-v4.woff2" as="font" type="font/woff2" crossorigin><?php endif; ?>
<link rel="preload" href="<?= $assetBase ?>outfit-var-europe.woff2" as="font" type="font/woff2" crossorigin>
<script type="application/json" id="ui-runtime"><?= json_encode($uiRuntime + ['messages'=>$uiMessages], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= $assetBase ?>theme-init.js"></script><link rel="stylesheet" href="<?= $assetBase ?>style.css?v=<?= \LightHoursSite\STYLE_VERSION ?>"><script src="<?= $assetBase ?>planner-core.js?v=9" defer></script>
<?php if ($editable): ?><script src="<?= $assetBase ?>subscriptions.js?v=4" defer></script><?php endif; ?>
<script src="<?= $assetBase ?>app.js?v=16" defer></script>
<script src="<?= $assetBase ?>share.js?v=09" defer></script>
</head>
<body>
<a class="skip" href="#planner"><?= ui('Zum Kalenderplaner') ?></a>
<header class="header wrap">
<a class="brand" href="#" aria-label="<?= ui('lighthours Startseite') ?>"><img src="<?= $assetBase ?>mark.svg" width="34" height="34" alt="">lighthours<span class="brand-dot">.</span></a>
<nav id="main-navigation" aria-label="<?= ui('Hauptnavigation') ?>"><a class="mobile-planner" href="#planner"><?= ui('Zum Kalenderplaner') ?></a><a href="#licht"><?= ui('Das Licht') ?></a><a class="desktop-steps" href="#ablauf"><?= ui('So funktioniert’s') ?></a><?php if (LH_SOURCE_URL !== ''): ?><a href="<?= htmlspecialchars(LH_SOURCE_URL, ENT_QUOTES, 'UTF-8') ?>"><?= ui('Open Source') ?> <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a><?php endif; ?><?php if ($editable): ?>
<button id="my-subscriptions" type="button" aria-haspopup="dialog" aria-controls="saved-dialog"><?= ui('Meine Abos') ?></button>
<?php endif; ?></nav>
<div class="header-actions"><?php if (defined('LH_COFFEE_USER') && LH_COFFEE_USER !== ''): ?><a class="coffee-link" href="https://www.buymeacoffee.com/<?= rawurlencode(LH_COFFEE_USER) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= ui('Buy me a coffee – Projekt unterstützen') ?>" title="<?= ui('Buy me a coffee – Projekt unterstützen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h12v7a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5ZM16 9h2a3 3 0 0 1 0 6h-2M7 2v3m4-3v3m4-3v3M3 22h15"/></svg><span>Buy me a coffee</span></a><?php endif; ?><details class="language-switch"><summary><span class="sr-only"><?= ui('Sprache') ?> </span><span class="language-current"><?= $languages[$uiLanguage] ?></span><span class="language-code"><?= strtoupper($uiLanguage) ?></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></summary><ul><?php foreach ($languages as $code => $name): ?><li><a href="<?= htmlspecialchars(languageUrl($code), ENT_QUOTES, 'UTF-8') ?>" lang="<?= $code ?>" hreflang="<?= $code ?>"<?= $code === $uiLanguage ? ' aria-current="page"' : '' ?>><?= $name ?></a></li><?php endforeach; ?></ul></details><button class="theme" id="theme" aria-label="<?= ui('Auto') ?> · <?= ui('Farbmodus: Automatisch') ?>" title="<?= ui('Farbmodus wechseln') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 4a8 8 0 0 1 0 16Z"/></svg><span id="theme-label"><?= ui('Auto') ?></span></button><a class="button small" href="#planner"><?= ui('Kalender erstellen') ?> <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a><button type="button" class="menu-toggle" id="menu-toggle" aria-label="<?= ui('Menü öffnen') ?>" aria-expanded="false" aria-controls="main-navigation"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button></div>
</header>
<main>
<section class="hero wrap">
<div class="hero-copy"><p class="eyebrow"><span class="status-dot"></span> <?= ui('FÜR FOTOGRAFIE, FILM & DRAUSSENSEIN') ?></p><h1><?= ui('Das beste Licht.') ?><br><?= ui('Schon') ?> <em><?= ui('eingeplant.') ?></em></h1><p class="intro"><?= ui('Goldene und Blaue Stunde, direkt in deinem Kalender. Für deinen Ort. Jeden Tag aktuell. Damit du draußen bist, wenn es sich lohnt.') ?></p><div class="hero-actions"><a class="button" href="#planner"><?= ui('Dein Licht planen') ?> <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a><span class="hero-note"><?= ui('Kostenlos. Ohne Konto.') ?><br> <?= ui('In deinem Kalender zu Hause.') ?></span></div></div>
<div class="hero-visual"><picture><source type="image/avif" srcset="<?= $assetBase ?>landscape-480.avif 480w, <?= $assetBase ?>landscape-800.avif 800w, <?= $assetBase ?>landscape-1200.avif 1200w, <?= $assetBase ?>landscape-1600.avif 1600w" sizes="(max-width: 440px) 400px, (max-width: 800px) 740px, (max-width: 1100px) 820px, 900px"><source type="image/webp" srcset="<?= $assetBase ?>landscape-480.webp 480w, <?= $assetBase ?>landscape-800.webp 800w, <?= $assetBase ?>landscape-1200.webp 1200w, <?= $assetBase ?>landscape-1600.webp 1600w" sizes="(max-width: 440px) 400px, (max-width: 800px) 740px, (max-width: 1100px) 820px, 900px"><img class="landscape" src="<?= $assetBase ?>landscape-1200.webp" width="2000" height="1192" sizes="(max-width: 440px) 400px, (max-width: 800px) 740px, (max-width: 1100px) 820px, 900px" alt="<?= ui('Warmes Sonnenlicht über nebligen Bergkämmen') ?>" fetchpriority="high" decoding="async"></picture><div class="image-shade"></div><div class="photo-label"><span class="tiny-line"></span> <?= ui('WENIGER SUCHEN. MEHR DRAUSSEN SEIN.') ?></div><div class="floating-event"><div class="event-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17h18M5 21h14M12 2v3M4 7l2 2M20 7l-2 2M7 17a5 5 0 1 1 10 0"/></svg></div><div><span><?= ui('So steht’s in deinem Kalender') ?></span><strong><?= ui('Goldene Stunde') ?></strong><small><?= ui('Dein Ort · täglich aktualisiert') ?></small></div><span class="event-check" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4 10-10"/></svg></span></div><span class="photo-caption"><?= ui('Licht, für das sich frühes Aufstehen lohnt.') ?></span></div>
<div class="hero-foot"><span><?= ui('Ein Abo. Dein gewohnter Kalender.') ?></span><div><span><?= ui('Apple Kalender') ?></span><span><?= ui('Google Kalender') ?></span><span>Outlook</span><span>iCal / ICS</span></div><?php if (LH_SOURCE_URL !== ''): ?><a href="<?= htmlspecialchars(LH_SOURCE_URL, ENT_QUOTES, 'UTF-8') ?>"><?= ui('Offener Code. Freie Nutzung.') ?> <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a><?php endif; ?></div>
</section>
<section class="how-compact wrap" id="ablauf" aria-label="<?= ui('So funktioniert’s') ?>"><ol><li><span>1</span><div><strong><?= ui('Ort wählen') ?></strong><p><?= ui('Stadt, Adresse oder Fotospot.') ?></p></div></li><li><span>2</span><div><strong><?= ui('Licht auswählen') ?></strong><p><?= ui('Gold, Blau und deine Erinnerungen.') ?></p></div></li><li><span>3</span><div><strong><?= ui('Einmal abonnieren') ?></strong><p><?= ui('Direkt in deinem Kalender.') ?></p></div></li></ol></section>
<span id="generator" aria-hidden="true"></span>
<section class="planner-section" id="planner" tabindex="-1"><div class="wrap"><div class="section-head"><div><p class="eyebrow"><?= ui('DEIN ORT. DEIN LICHT.') ?></p><h2><?= ui('Der nächste gute Moment') ?> <em><?= ui('beginnt hier.') ?></em></h2></div><p><?= ui('Wähle einen Ort und sieh direkt, wann das Licht passt. Deine Lichtphasen und Erinnerungen bestimmst du selbst.') ?></p></div>
<div class="edit-banner" id="edit-banner" tabindex="-1" hidden>
<strong><?= ui('Abo bearbeiten') ?></strong>
<a href="#calendar-setup"><span><?= ui('Zum Speichern') ?></span> <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16m-6-6 6 6 6-6"/></svg></a>
</div>
<div class="planner-grid"><div class="planner-controls"><div class="step-title"><span>1</span><h3><?= ui('Wo zieht es dich hin?') ?></h3></div>
<form id="search-form"><label class="sr-only" for="place"><?= ui('Stadt, Adresse oder Postleitzahl') ?></label><div class="search-field"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/></svg><input id="place" aria-describedby="search-privacy" name="q" placeholder="<?= ui('Ort oder PLZ') ?>" autocomplete="off" minlength="2" maxlength="200" required><button type="submit" id="search-button"><?= ui('Suchen') ?></button></div></form>
<p class="field-note" id="search-privacy"><?= ui('Bei der Suche geben wir deine Eingabe an einen Ortsdienst weiter.') ?> <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer"><?= ui('Ortsdaten') ?> © OpenStreetMap</a> · <a href="lh-datenschutz.php?lang=<?= $guideLang ?>#search" hreflang="<?= $guideLang ?>"><?= ui(in_array($uiLanguage, ['de','en'], true) ? 'Datenschutz' : 'Datenschutz (Englisch)') ?></a></p>
<p id="search-status" class="field-note" role="status"></p><div id="results" class="search-results"></div>
<div class="presets" aria-label="<?= ui('Orte ausprobieren') ?>"><span><?= ui('Ausprobieren') ?></span><button type="button" data-city="bremen"><?= ui('Bremen') ?></button><button type="button" data-city="berlin"><?= ui('Berlin') ?></button><button type="button" data-city="lisbon"><?= ui('Lissabon') ?></button></div>


<div class="control-divider"></div><div class="step-title"><span>2</span><h3><?= ui('Welches Licht suchst du?') ?></h3></div>
<fieldset class="phase-options"><legend class="sr-only"><?= ui('Lichtphasen wählen') ?></legend><label><input type="checkbox" value="golden_morning" checked><span class="phase-dot gold"></span><?= ui('Goldener Morgen') ?></label><label><input type="checkbox" value="golden_evening" checked><span class="phase-dot gold"></span><?= ui('Goldener Abend') ?></label><label><input type="checkbox" value="blue_morning"><span class="phase-dot blue"></span><?= ui('Blauer Morgen') ?></label><label><input type="checkbox" value="blue_evening" checked><span class="phase-dot blue"></span><?= ui('Blauer Abend') ?></label></fieldset>
<label class="simple-reminder" for="reminder">
<span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 10a7 7 0 0 1 14 0c0 4 2 6 2 7H3c0-1 2-3 2-7ZM10 21h4M12 2V1"/></svg><?= ui('Erinnerung') ?></span><select id="reminder"><option value=""><?= ui('Keine Erinnerung') ?></option><option value="15"><?= ui('15 Minuten vorher') ?></option><option value="30" selected><?= ui('30 Minuten vorher') ?></option><option value="60"><?= ui('Eine Stunde vorher') ?></option></select></label>
<details class="options">
<summary><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h3m5 0h10M3 17h10m5 0h3"/><circle cx="8.5" cy="7" r="2.5"/><circle cx="15.5" cy="17" r="2.5"/></svg>
<?= ui('Erweiterte Einstellungen') ?><svg class="chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
<div class="option-fields">
<label for="period"><?= ui('Zeitraum') ?><select id="period"><option value="1"><?= ui('1 Monat') ?></option><option value="3"><?= ui('3 Monate') ?></option><option value="6"><?= ui('6 Monate') ?></option><option value="12" selected><?= ui('12 Monate') ?></option><option value="24"><?= ui('24 Monate') ?></option><option value="36"><?= ui('36 Monate') ?></option><option value="60"><?= ui('60 Monate') ?></option><option value="custom"><?= ui('Eigenes Enddatum') ?></option></select></label>
<label for="end-date" id="end-date-field" hidden><?= ui('Enddatum') ?><input type="date" id="end-date"></label>
<label class="rolling-option wide"><input type="checkbox" id="rolling" checked><?= ui('Zeitraum bei jedem Abo-Abruf weiterschieben') ?></label><p id="rolling-hint" class="field-note wide"><?= ui('Die kommenden 12 Monate bleiben im Abo aktuell.') ?></p><p id="size-hint" class="field-note wide" hidden><?= ui('Lange Zeiträume mit vielen Lichtphasen erzeugen große Kalenderdateien und können beim Laden länger dauern.') ?></p>
<label for="days"><?= ui('Wochentage') ?><select id="days"><option value=""><?= ui('Alle Tage') ?></option><option value="6,7"><?= ui('Nur am Wochenende') ?></option><option value="1,2,3,4,5"><?= ui('Montag bis Freitag') ?></option><option value="custom"><?= ui('Eigene Auswahl') ?></option></select></label>
<fieldset id="weekday-options" class="weekday-options wide" hidden><legend><?= ui('Deine Wochentage') ?></legend><label><input type="checkbox" value="1" checked><span><?= ui('Mo') ?></span></label><label><input type="checkbox" value="2" checked><span><?= ui('Di') ?></span></label><label><input type="checkbox" value="3" checked><span><?= ui('Mi') ?></span></label><label><input type="checkbox" value="4" checked><span><?= ui('Do') ?></span></label><label><input type="checkbox" value="5" checked><span><?= ui('Fr') ?></span></label><label><input type="checkbox" value="6" checked><span><?= ui('Sa') ?></span></label><label><input type="checkbox" value="7" checked><span><?= ui('So') ?></span></label></fieldset>
<label for="prep"><?= ui('Zusätzliche Vorbereitungszeit') ?><select id="prep"><option value=""><?= ui('Keine') ?></option><option value="60"><?= ui('1 Stunde vorher') ?></option><option value="120"><?= ui('2 Stunden vorher') ?></option><option value="180"><?= ui('3 Stunden vorher') ?></option></select></label><p class="field-note wide"><?= ui('Die Vorbereitungszeit ist ein zweiter Alarm, nur für die Goldene Stunde. Erinnerungen aus Abos werden je nach Kalender-App unterschiedlich unterstützt.') ?></p>
<label for="cal-lang"><?= ui('Sprache der Kalendertermine') ?><select id="cal-lang"><?php foreach ($languages as $code => $name): ?><option value="<?= $code ?>"<?= $uiLanguage === $code ? ' selected' : '' ?>><?= $name ?></option><?php endforeach; ?></select></label>
<label for="timezone"><?= ui('Zeitzone') ?><input id="timezone" aria-describedby="timezone-hint times-status" value="Europe/Berlin" spellcheck="false"></label>
<p id="timezone-hint" class="field-note wide"><?= ui('Die Zeiten gelten in der Zeitzone des Aufnahmeorts. Den Vorschlag nach der Ortssuche oder einem Kartenwechsel bitte prüfen.') ?></p>
</div>
<details class="optional-location"><summary><?= ui('Genauer Spot & Umkreis') ?> <span class="optional-label"><?= ui('optional') ?></span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary><div class="optional-content"><p id="coordinates" class="field-note">53.0793° N · 8.8017° E</p><div class="map-section"><div class="map-placeholder" id="map-placeholder"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 5 6-2 6 2 6-2v16l-6 2-6-2-6 2Zm6-2v16m6-14v16"/></svg><h4><?= ui('Deinen Fotospot genauer wählen.') ?></h4><p><?= ui('Karte laden, Mittelpunkt verschieben und deinen Umkreis sehen.') ?></p><button type="button" id="load-map" aria-describedby="map-privacy" class="button secondary"><?= ui('Karte laden') ?></button><small id="map-privacy"><?= ui('Beim Laden erhält der Kartendienst deine IP-Adresse und den Kartenausschnitt. Du kannst die Karte jederzeit deaktivieren.') ?></small></div><div id="map" class="location-map" role="region" aria-label="<?= ui('Karte mit Mittelpunkt und Umkreis') ?>" hidden></div><button type="button" class="button secondary small" id="unload-map" hidden><?= ui('Karte deaktivieren') ?></button><p id="map-status" class="field-note" role="status"></p><p class="field-note map-instructions" id="map-instructions" hidden><?= ui('Klicke auf die Karte oder ziehe die Markierung. Mit den Koordinaten darunter kannst du den Punkt auch ohne Karte genau festlegen. Die Zeitzone bitte nach einem größeren Ortswechsel prüfen.') ?></p><details class="coordinate-options"><summary><?= ui('Koordinaten direkt eingeben') ?></summary><form id="coordinates-form"><label for="latitude"><?= ui('Breitengrad') ?><input id="latitude" type="number" min="-90" max="90" step="any" value="53.0793" required></label><label for="longitude"><?= ui('Längengrad') ?><input id="longitude" type="number" min="-180" max="180" step="any" value="8.8017" required></label><button type="submit"><?= ui('Punkt übernehmen') ?></button></form></details></div><fieldset class="radius-control"><legend><?= ui('Wie weit bist du unterwegs?') ?></legend><div class="radius-heading"><label for="radius"><?= ui('Umkreis um') ?> <span id="radius-place"><?= ui('Bremen') ?></span></label><div class="radius-value"><input id="radius-value" type="number" min="1" max="150" step="1" value="50" aria-label="<?= ui('Radius in Kilometern') ?>" aria-describedby="radius-status radius-hint"><span><?= ui('km') ?></span></div></div><input id="radius" type="range" min="1" max="150" step="1" value="50" aria-label="<?= ui('Umkreis einstellen') ?>" aria-valuetext="50 Kilometer" aria-describedby="radius-status radius-hint"><div class="radius-scale" aria-hidden="true"><span><?= ui('1 km') ?></span><span><?= ui('150 km') ?></span></div><div class="radius-presets" aria-label="<?= ui('Radius-Schnellwahl') ?>"><button type="button" data-radius="25" aria-pressed="false"><?= ui('25 km') ?></button><button type="button" data-radius="50" aria-pressed="true"><?= ui('50 km') ?></button><button type="button" data-radius="100" aria-pressed="false"><?= ui('100 km') ?></button><button type="button" data-radius="150" aria-pressed="false"><?= ui('150 km') ?></button></div><div class="radius-estimate"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/></svg><p id="radius-status" role="status" aria-live="polite"><?= ui('Die Zeitabweichung wird geschätzt …') ?></p></div><p id="radius-hint" class="field-note"><?= ui('Ein Kalender für deine Region: Die Termine gelten weiter für den Mittelpunkt. Der Radius zeigt dir, mit welcher zeitlichen Abweichung du grob rechnen solltest.') ?></p><details class="radius-explanation"><summary><?= ui('Wie genau ist die Schätzung?') ?></summary><p class="field-note"><?= ui('Die Näherung berücksichtigt den Ost-West-Abstand und den Breitengrad mit einem pauschalen Zuschlag. Sie vergleicht nicht alle Orte im Umkreis. Abweichungen nach Norden oder Süden, die Jahreszeit und besonders Polarregionen können stärker ins Gewicht fallen. Für zeitkritische Aufnahmen wähle den genauen Aufnahmeort. Berge, Gebäude und Wetter verändern zusätzlich das sichtbare Licht.') ?></p></details></fieldset></div></details>
</details>
<section class="subscription-section" tabindex="-1" id="calendar-setup" aria-label="<?= ui('Kalender abonnieren') ?>">
<button type="button" class="button" id="open-calendar" aria-haspopup="dialog" aria-controls="calendar-dialog" disabled>
<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-9 3v5m-2.5-2.5h5"/></svg>
<span><?= ui('Kalender abonnieren') ?></span></button>
<?php if ($editable): ?>
<button type="button" class="button" id="save-sub" disabled hidden><?= ui('Änderungen speichern') ?></button>
<p class="sub-status" id="sub-status" role="status" tabindex="-1"></p>
<?php endif; ?>
<p id="setup-error" class="field-note" role="status"></p>
</section>
<a class="mobile-preview-link" href="#light-preview"><?= ui('Lichtvorschau ansehen') ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16m-6-6 6 6 6-6"/></svg></a>
</div>
<div class="light-preview" id="light-preview" tabindex="-1" aria-busy="true"><div class="preview-top"><span class="eyebrow"><?= ui('DEINE LICHTVORSCHAU') ?></span><span class="local-time"><?= ui('Ortszeit') ?></span></div><div class="location-heading"><h3 id="location-name" tabindex="-1"><?= ui('Bremen') ?></h3><label class="date-picker" for="date"><span class="sr-only"><?= ui('Datum') ?></span><input type="date" id="date" required></label></div><div id="sun-times" class="sun-times"></div><div id="times" class="times" aria-live="polite"><p><?= ui('Lichtzeiten werden berechnet …') ?></p></div><p id="times-status" class="field-note" role="status"></p><div id="day-timeline" class="day-timeline"></div><p class="calculation-note sr-only"><?= ui('Nach Sonnenstand berechnet. Wetter, Berge und Gebäude können das sichtbare Licht verändern.') ?></p>
<div class="preview-actions"><a class="week-jump" href="#week-preview"><?= ui('Sieben Tage vergleichen') ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16m-6-6 6 6 6-6"/></svg></a>
<button type="button" class="share-launch" id="share-times" disabled aria-haspopup="dialog">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V3m-5 5 5-5 5 5M5 12H3v9h18v-9h-2"/></svg><?= ui('Lichtzeiten teilen') ?></button>
</div></div></div>
<?php if ($editable): ?>
<dialog id="saved-dialog" aria-labelledby="saved-title">
<div class="share-heading"><h2 id="saved-title"><?= ui('Meine Abos') ?></h2>
<form method="dialog"><button class="share-close" aria-label="<?= ui('Schließen') ?>" autofocus><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg></button></form></div>
<p id="saved-info" role="status"></p>
<ul id="saved-list"></ul>
<a class="sub-text" href="./?lang=<?= $uiLanguage ?>#planner"><?= ui('Neuen Kalender erstellen') ?></a>
</dialog>
<?php endif; ?>
<dialog id="calendar-dialog" aria-labelledby="calendar-title" aria-describedby="calendar-summary">
<div class="share-heading"><h2 id="calendar-title"><?= ui('Kalender abonnieren') ?></h2>
<form method="dialog"><button class="share-close" aria-label="<?= ui('Schließen') ?>" autofocus><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg></button></form></div>
<p id="calendar-summary"></p>
<?php if ($editable): ?>
<div id="create-panel">
<label for="editable-choice"><input type="checkbox" id="editable-choice" autocomplete="off" aria-describedby="editable-note">
<?= ui('Kalender später bearbeiten') ?></label>
<p id="editable-note"><?= ui('Dafür speichern wir deinen Ort und deine Einstellungen. Mit einem privaten Link kannst du sie jederzeit ändern.') ?></p>
<div class="access-pref" id="note-control" hidden>
<label for="include-note"><input type="checkbox" id="include-note" autocomplete="off" aria-describedby="note-warning"><?= ui('Bearbeitungslink in den Terminnotizen') ?></label>
<p id="note-warning" aria-live="polite"><?= ui('Wer den Termin oder die Kalenderadresse erhält, kann über diesen Link dein ganzes Abo ändern, auch den Ort. Schaltest du die Option aus, werden bisherige Terminlinks ungültig.') ?></p>
</div>
<button type="button" class="button" id="create-sub" disabled hidden><?= ui('Bearbeitbares Abo erstellen') ?></button>
</div>
<div id="private-panel" class="manage-link" hidden>
<h3 tabindex="-1"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 10h14v11H5zM8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg><?= ui('Dein privater Bearbeitungslink') ?></h3>
<p id="edit-note"><?= ui('Sichere diesen Link für dich. Nur damit kannst du dein Abo löschen oder den Zugriff über Termine abschalten. Wer ihn hat, kann das auch. Wir können ihn nicht wiederherstellen.') ?></p>
<button type="button" class="button small secondary" id="copy-edit"><?= ui('Bearbeitungslink kopieren') ?></button>
<input type="text" id="edit-url" readonly autocomplete="off" spellcheck="false" aria-label="<?= ui('Dein privater Bearbeitungslink') ?>" aria-describedby="edit-note" hidden>
<p class="field-note" id="edit-copy-status" role="status"></p>
<div class="access-pref">
<label for="remember-sub"><input type="checkbox" id="remember-sub" autocomplete="off" aria-describedby="remember-hint"><?= ui('In diesem Browser merken') ?></label>
<p id="remember-hint"><?= ui('Unter „Meine Abos“ kann jeder mit Zugriff auf diesen Browser dein Abo öffnen.') ?></p>
<p id="remember-status" role="status"></p>
</div>
</div>
<p class="sub-status" role="status" id="create-status" tabindex="-1"></p>
<?php endif; ?>
<div id="subscription-links">
<div class="calendar-actions">
<a id="apple-subscribe" aria-disabled="true"><?= ui('Apple Kalender') ?></a>
<a id="google-subscribe" aria-disabled="true" target="_blank" rel="noopener noreferrer"><?= ui('Google Kalender') ?></a>
<a id="outlook-subscribe" aria-disabled="true" target="_blank" rel="noopener noreferrer">Outlook</a>
<button id="copy-feed" type="button" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m10 13 4-4M7 11 5 13a4.25 4.25 0 0 0 6 6l3-3a4.25 4.25 0 0 0 0-6M17 13l2-2a4.25 4.25 0 0 0-6-6l-3 3a4.25 4.25 0 0 0 0 6"/></svg><?= ui('Kalenderlink kopieren') ?></button>
</div>
<input type="text" id="feed-url" aria-label="<?= ui('Kalenderadresse zum Abonnieren') ?>" readonly spellcheck="false" hidden>
<p id="copy-status" class="field-note" role="status"></p>
<p id="subscription-note" class="field-note"></p>
<details class="subscription-help"><summary><?= ui('So richtest du dein Kalender-Abo ein') ?></summary><div class="help-content"><h4><?= ui('Apple Kalender') ?></h4><p><?= ui('„Apple Kalender“ öffnet ein neues Kalender-Abo. Alternativ in Kalender „Ablage → Neues Kalenderabonnement“ wählen und die kopierte Adresse einfügen. Auf dem iPhone in der Kalender-App über „Kalender → Hinzufügen → Kalenderabonnement hinzufügen“.') ?></p><a href="https://support.apple.com/<?= ['de'=>'de-de','en'=>'en-us','fr'=>'fr-fr','es'=>'es-es','it'=>'it-it','pt'=>'pt-pt','pl'=>'pl-pl','nl'=>'nl-nl','ja'=>'ja-jp'][$uiLanguage] ?>/102301" target="_blank" rel="noopener noreferrer"><?= ui('Anleitung von Apple') ?></a><h4><?= ui('Google Kalender') ?></h4><p><?= ui('Im Browser „Weitere Kalender → Über URL“ wählen und die Adresse einfügen. Die Ersteinrichtung erfolgt im Web; anschließend erscheint das Abo auch in der App. Google bestimmt, wann neue Daten abgerufen werden.') ?></p><a href="https://support.google.com/calendar/answer/37100?hl=<?= $uiLanguage ?>" target="_blank" rel="noopener noreferrer"><?= ui('Anleitung von Google') ?></a><h4>Outlook</h4><p><?= ui('„Kalender hinzufügen → Aus dem Web abonnieren“ wählen, Adresse einfügen und speichern. Bei einem Geschäfts- oder Schulkonto kann die Organisation externe Abos beschränken.') ?></p><a href="https://support.microsoft.com/en-us/outlook/import-or-subscribe-to-a-calendar-in-outlook-com-or-outlook-on-the-web" target="_blank" rel="noopener noreferrer"><?= ui('Anleitung von Microsoft') ?></a><p><?= ui('Abos rufen den Kalender regelmäßig neu ab. Ein Dateiimport ist eine Momentaufnahme und wird nicht automatisch aktualisiert. Wie häufig aktualisiert wird und welche Alarme erscheinen, bestimmt deine Kalender-App.') ?></p></div></details>
</div>
<div id="one-off"><a id="download" class="download-link" aria-describedby="download-hint" aria-disabled="true" download><?= ui('ICS-Datei einmalig herunterladen') ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M5 16v5h14v-5"/></svg></a><p class="sr-only" id="download-hint"><?= ui('Der Download übernimmt deinen gewählten Zeitraum und die Optionen. Er wird nach dem Import nicht automatisch aktualisiert.') ?></p></div>
<?php if ($editable): ?>
<div class="sub-footer" id="sub-footer" hidden>
<a class="sub-text" href="./?lang=<?= $uiLanguage ?>#planner"><?= ui('Neuen Kalender erstellen') ?></a>
<button class="sub-text" id="delete-sub" type="button"><?= ui('Abo löschen') ?></button>
</div>
<?php endif; ?>
</dialog>
<div class="recommend"><button type="button" id="recommend" aria-haspopup="dialog"><?= ui('LightHours weiterempfehlen') ?> <span aria-hidden="true">↗</span></button>
<span><?= ui('Nur der Link zur Startseite, ohne deinen Ort.') ?></span></div>
<section class="week-section" aria-labelledby="week-title"><div class="week-heading"><div><p class="eyebrow"><?= ui('DIE NÄCHSTEN SIEBEN TAGE') ?></p><h3 id="week-title"><?= ui('Wann passt dein nächstes Shooting?') ?></h3></div><p><?= ui('Ab deinem ausgewählten Vorschau-Datum. Alle Zeiten am Aufnahmeort; die Tagesauswahl deines Kalenders wird berücksichtigt.') ?></p></div><div id="week-preview" class="week-preview" aria-live="polite"><p><?= ui('Die Wochenvorschau wird geladen …') ?></p></div></section>
<noscript><p><?= ui('Für die interaktive Vorschau bitte JavaScript aktivieren.') ?></p></noscript>
</div></section>
<section class="light-section wrap" id="licht" tabindex="-1"><div class="section-head"><div><p class="eyebrow"><?= ui('ZWEI STUNDEN. TAUSEND MÖGLICHKEITEN.') ?></p><h2><?= ui('Zwei Lichtstimmungen.') ?><br><?= ui('Dein passender Moment.') ?></h2></div><p><?= ui('Das Licht verändert ein Bild. lighthours hilft dir, den passenden Zeitpunkt dafür freizuhalten.') ?></p></div><div class="light-cards"><article class="light-card golden-card"><span class="card-kicker"><?= ui('WARM. WEICH. GERICHTET.') ?></span><div class="light-art golden-art" aria-hidden="true"><div></div></div><h3><?= ui('Die Goldene Stunde.') ?></h3><p><?= ui('Tiefe Sonne, lange Schatten, warme Hauttöne. Für Porträts, Landschaften und alles, was im letzten Licht noch ein bisschen besser aussieht.') ?></p><span class="card-foot"><?= ui('Morgens & abends · Sonnenhöhe −4° bis +6°') ?></span></article><article class="light-card blue-card"><span class="card-kicker"><?= ui('RUHIG. KÜHL. VOLLER TIEFE.') ?></span><div class="light-art blue-art" aria-hidden="true"><div class="twilight-glow"></div></div><h3><?= ui('Die Blaue Stunde.') ?></h3><p><?= ui('Wenn die Stadt zu leuchten beginnt und der Himmel noch nicht ganz dunkel ist. Für Architektur, Nachtaufnahmen und den Moment dazwischen.') ?></p><span class="card-foot"><?= ui('Vor & nach dem Tag · Sonnenhöhe −6° bis −4°') ?></span></article></div><details class="explanation"><summary><?= ui('Warum endet die Goldene Stunde erst nach dem Sonnenuntergang?') ?></summary><p><?= ui('Die Lichtphasen folgen dem Sonnenstand. Auch nach dem Untergang beleuchtet die Sonne die Atmosphäre weiter. Das warme Nachglühen zählt bis −4° zur Goldenen Stunde. Direktes Seitenlicht für ein Porträt ist dann schon vorbei; für Silhouetten und Stadtaufnahmen kann der Himmel weiterhin passen. Deshalb nennt der Kalender den Sonnenuntergang als zusätzlichen Bezugspunkt.') ?></p></details></section>

<section id="guides" class="wrap guides" aria-labelledby="guides-title">
<h2 id="guides-title"><?= ui('Ratgeber') ?></h2>
<nav class="guide-links" lang="<?= $guideLang ?>" aria-labelledby="guides-title">
<?php foreach ($guides as $slug=>$versions): ?>
<a href="guide.php?topic=<?= $slug ?>&amp;lang=<?= $guideLang ?>"><?= htmlspecialchars($versions[$guideLang][0], ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">→</span></a>
<?php endforeach; ?>
</nav></section>
<section class="open-section wrap"><div class="open-mark" aria-hidden="true">&lt;/&gt;</div><p class="eyebrow"><?= ui('FÜR ALLE.') ?></p><h2><?= ui('Gutes Licht gehört niemandem.') ?><br><?= ui('Dieser Code gehört allen.') ?></h2><p><?= ui('lighthours ist kostenlos und Open Source. Du kannst den Code ansehen, Verbesserungen beitragen oder das Projekt selbst betreiben. Ohne Konto und ohne Werbenetzwerke.') ?></p><div class="open-links"><?php if (LH_SOURCE_URL !== ''): ?><a class="button secondary" href="<?= htmlspecialchars(LH_SOURCE_URL, ENT_QUOTES, 'UTF-8') ?>"><?= ui('Auf GitHub ansehen') ?> <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a><?php endif; ?><?php if (LH_SOURCE_URL !== ''): ?><a class="text-link" href="<?= htmlspecialchars(\LightHours\report_url(), ENT_QUOTES, 'UTF-8') ?>"><?= ui('Idee oder Fehler melden') ?> <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg></a><?php endif; ?><?php if (defined('LH_COFFEE_USER') && LH_COFFEE_USER !== ''): ?><a class="text-link coffee-support" href="https://www.buymeacoffee.com/<?= rawurlencode(LH_COFFEE_USER) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= ui('Buy me a coffee – Projekt unterstützen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h12v7a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5ZM16 9h2a3 3 0 0 1 0 6h-2M7 2v3m4-3v3m4-3v3M3 22h15"/></svg>Buy me a coffee</a><?php endif; ?></div></section>
</main>
<footer class="footer wrap"><div><a class="brand" href="#"><img src="<?= $assetBase ?>mark.svg" width="28" height="28" alt="">lighthours.</a><p><?= ui('Weniger auf die Uhr schauen.') ?><br><?= ui('Mehr aus dem Licht machen.') ?></p></div><div class="footer-links"><a href="./"><?= ui('Startseite') ?></a><?php if (LH_SOURCE_URL !== ''): ?><a href="<?= htmlspecialchars(LH_SOURCE_URL, ENT_QUOTES, 'UTF-8') ?>">GitHub</a><?php endif; ?><?php if (defined('LH_COFFEE_USER') && LH_COFFEE_USER !== ''): ?><a class="coffee-support" href="https://www.buymeacoffee.com/<?= rawurlencode(LH_COFFEE_USER) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= ui('Buy me a coffee – Projekt unterstützen') ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h12v7a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5ZM16 9h2a3 3 0 0 1 0 6h-2M7 2v3m4-3v3m4-3v3M3 22h15"/></svg>Buy me a coffee</a><?php endif; ?><a href="lh-datenschutz.php?lang=<?= in_array($uiLanguage, ['pl','nl','ja'], true) ? 'en' : $uiLanguage ?>"><?= ui(in_array($uiLanguage, ['pl','nl','ja'], true) ? 'Datenschutz (Englisch)' : 'Datenschutz') ?></a><a href="impressum.php?lang=<?= in_array($uiLanguage, ['pl','nl','ja'], true) ? 'en' : $uiLanguage ?>"><?= ui(in_array($uiLanguage, ['pl','nl','ja'], true) ? 'Impressum (Englisch)' : 'Impressum') ?></a></div><?php if ($activeCalendars !== null): ?><div class="calendar-stats"><div class="stats-number"><?= uiNumber($activeCalendars) ?><span><?= calendarCountLabel($activeCalendars) ?></span></div><div><strong><?= ui('Das nächste Licht steht schon im Kalender.') ?></strong><p><?= ui('Kalender mit Abruf in den letzten 30 Tagen. Ohne weitere Abrufe fallen sie nach dieser Frist aus der Zahl. Gezählt werden Kalender, keine Personen.') ?></p><small><?= ui('Auch einmalige Downloads werden mitgezählt.') ?></small></div></div><?php endif; ?><div class="footer-bottom"><span><?= ui('Code unter MIT-Lizenz') ?></span><a href="https://unsplash.com/photos/1Z2niiBPg5A" target="_blank" rel="noopener noreferrer"><?= ui('Foto: v2osk / Unsplash') ?></a></div></footer>
<dialog id="share-dialog" aria-labelledby="share-title">
<div class="share-heading"><h2 id="share-title"><?= ui('Lichtzeiten teilen') ?></h2>
<form method="dialog"><button class="share-close" aria-label="<?= ui('Schließen') ?>" autofocus>×</button></form></div>
<div class="share-layout">
<div id="share-art"><canvas id="share-canvas" width="1080" height="1350" role="img" aria-label="<?= ui('Vorschau') ?>"></canvas></div>
<div class="share-controls">
<div id="share-settings">
<label for="share-name"><?= ui('Ortsname im Bild und Text (optional)') ?></label>
<input id="share-name" maxlength="48" autocomplete="off" aria-describedby="share-advice">
<p id="share-advice"><?= ui('Nur öffentlich sichtbare Namen verwenden. Leer lassen, um den Ort auszublenden.') ?></p>
<label for="share-format"><?= ui('Bildformat') ?></label>
<select id="share-format"><option value="1350">Feed · 4:5</option><option value="1920">Story · 9:16</option><option value="1080">1:1</option></select>
<div class="share-actions"><button class="button small" id="save-card"><?= ui('Bild speichern') ?></button>
<button class="button secondary small" id="send-card" hidden><?= ui('Bild teilen') ?></button></div>
<label class="spot-permission"><input type="checkbox" id="share-exact" autocomplete="off"><?= ui('Genaue Koordinaten im Link teilen') ?></label>
<p id="share-warning" hidden><?= ui('Wer den Link erhält, sieht den genauen Fotospot.') ?></p>
</div>
<label for="share-text"><?= ui('Vorschau') ?></label>
<textarea id="share-text" rows="6" readonly spellcheck="false"></textarea>
<div class="share-actions"><button class="button small secondary" id="copy-share"><?= ui('Text und Link kopieren') ?></button>
<button id="send-text" class="button small secondary"><?= ui('Text teilen') ?></button></div>
<p role="status" id="share-feedback"></p>
</div></div></dialog>
</body></html>
<?php
if (!$uiNoIndex) \LightHoursSite\Pageview::schedule();
