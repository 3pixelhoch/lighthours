<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/UiLanguage.php';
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
$body = require $content;
header('Vary: Accept-Language', false);
header('Cache-Control: private, no-cache');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; connect-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
if (getenv('LH_STAGING') === '1') header('X-Robots-Tag: noindex, nofollow');
?>
<!doctype html>
<html lang="<?= $language ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $title ?> – lighthours</title>
<link rel="canonical" href="<?= $base ?>/<?= $path ?>?lang=<?= $language ?>">
<?php foreach (['de','en','x-default'] as $alternate): ?>
<link rel="alternate" hreflang="<?= $alternate ?>" href="<?= $base ?>/<?= $path ?>?lang=<?= $alternate === 'de' ? 'de' : 'en' ?>">
<?php endforeach; ?>
<link rel="icon" href="<?= $assets ?>favicon.svg" type="image/svg+xml">
<script src="<?= $assets ?>theme-init.js"></script>
<link rel="stylesheet" href="<?= $assets ?>style.css?v=12">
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
  <p class="field-note"><?= $de ? 'Stand' : 'Updated' ?> · <?= gmdate('d.m.Y', (int) filemtime($content)) ?></p>
</main>
<footer class="wrap legal-links legal-footer">
  <a href="./?lang=<?= $language ?>"><?= $de ? 'Startseite' : 'Home' ?></a>
  <a href="lh-datenschutz.php?lang=<?= $language ?>"><?= $privacyTitle ?></a>
  <a href="impressum.php?lang=<?= $language ?>"><?= $imprintTitle ?></a>
</footer>
</body>
</html>
