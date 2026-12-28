<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/UiLanguage.php';
require_once __DIR__ . '/../Pageview.php';
require_once dirname(__DIR__) . '/engine/bootstrap.php';
$base = htmlspecialchars(\LightHours\base_url(), ENT_QUOTES, 'UTF-8');
$assets = 'assets/lh-next/';
$legacyLegal = dirname(__DIR__, 3) . '/legal';
$requested = $_GET['lang'] ?? null;
$language = \LightHoursSite\chooseUiLanguage(
    is_string($requested) ? $requested : null, $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '', ['de', 'en']
);
$de = $language === 'de';
$privacy = $seite === 'datenschutz';
$privacyTitle = $de ? 'Datenschutz' : 'Privacy policy';
$imprintTitle = $de ? 'Impressum' : 'Legal notice';
$title = $privacy ? $privacyTitle : $imprintTitle;
$path = $privacy ? 'lh-datenschutz.php' : 'impressum.php';
$content = "$legacyLegal/$seite-$language.php";
$preview = getenv('LH_STAGING') === '1';
\LightHoursSite\canonicalContent($path, $language, $preview);
$description = $privacy
    ? ($de ? 'So verarbeitet LightHours Ortsangaben, Kalenderabos und Aufrufe. Hier findest du deine Rechte und Einstellungen.'
           : 'How LightHours handles locations, calendar subscriptions and page views. Find your privacy rights and settings.')
    : ($de ? 'Verantwortung für LightHours, Kontakt, Anbieterinformationen und rechtliche Hinweise.'
           : 'Who runs LightHours, how to get in touch, and legal information about the website.');
$body = require $content;
header('Vary: Accept-Language', false);
header('Cache-Control: private, no-cache');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; connect-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
// Legal pages are public and linked directly, but outside the search sitemap.
header('X-Robots-Tag: '.($preview ? 'noindex, nofollow' : 'noindex, follow'));
?>
<!doctype html>
<html lang="<?= $language ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?> – lighthours</title>
<meta name="description" content="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>">
<?php if (\LightHoursSite\Pageview::configured()): ?><script defer src="<?= $assets ?>privacy.js?v=2"></script><?php endif; ?>
<link rel="canonical" href="<?= $base ?>/<?= $path ?>?lang=<?= $language ?>">
<?php foreach (['de','en','x-default'] as $alternate): ?>
<link rel="alternate" hreflang="<?= $alternate ?>" href="<?= $base ?>/<?= $path ?>?lang=<?= $alternate === 'de' ? 'de' : 'en' ?>">
<?php endforeach; ?>
<link rel="icon" href="<?= $assets ?>favicon.svg" type="image/svg+xml">
<script src="<?= $assets ?>theme-init.js"></script>
<link rel="stylesheet" href="<?= $assets ?>style.css?v=<?= \LightHoursSite\STYLE_VERSION ?>">
</head>
<body>
<header class="wrap legal-header">
  <a class="brand" href="./?lang=<?= $language ?>"><img src="<?= $assets ?>mark.svg" width="32" height="32" alt="">lighthours<span class="brand-dot">.</span></a>
  <div class="legal-links">
    <a lang="de" href="<?= $path ?>?lang=de"<?= $de ? ' aria-current="page"' : '' ?>>Deutsch</a>
    <a lang="en" href="<?= $path ?>?lang=en"<?= !$de ? ' aria-current="page"' : '' ?>>English</a>
  </div>
</header>
<main class="wrap legal-page">
  <h1><?= $title ?></h1>
  <?= $body ?>
  <?php if ($privacy && \LightHoursSite\Pageview::configured()): ?>
  <h2><?= $de ? 'Aufrufzählung' : 'Page views' ?></h2>
  <p><?= $de ? 'Bei einem Widerspruch speichern wir deine Auswahl in diesem Browser und setzen ein Sperr-Cookie für ein Jahr.' : 'If you object, we save your choice in this browser and set an opt-out cookie for one year.' ?></p>
  <button type="button" class="button" id="privacy-choice" hidden><?= $de ? 'Der Aufrufzählung widersprechen' : 'Object to page view counting' ?></button>
  <p id="privacy-status" role="status"></p>
  <?php endif; ?>
  <p class="field-note"><?= $de ? 'Stand' : 'Updated' ?> · <?= gmdate('d.m.Y', (int) filemtime($content)) ?></p>
</main>
<footer class="wrap legal-links legal-footer">
  <a href="./?lang=<?= $language ?>"><?= $de ? 'Startseite' : 'Home' ?></a>
  <a href="lh-datenschutz.php?lang=<?= $language ?>"><?= $privacyTitle ?></a>
  <a href="impressum.php?lang=<?= $language ?>"><?= $imprintTitle ?></a>
</footer>
</body>
</html>
