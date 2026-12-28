<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/lh-next/site.php';
require_once __DIR__ . '/lib/lh-next/Pageview.php';
$guides = require __DIR__ . '/lib/lh-next/guides.php';
$topic = $_GET['topic'] ?? '';
if (!is_string($topic) || !isset($guides[$topic])) {
    http_response_code(404);
    exit('404 · LightHours');
}
$lang = $uiLanguage === 'de' ? 'de' : 'en';
\LightHoursSite\canonicalContent('guide.php', $lang, $uiNoIndex);
$de = $lang === 'de';
$article = $guides[$topic][$lang];
[$short, $title, $intro] = $article;
$links = [
    'apple-calendar' => "https://support.apple.com/$lang-" . ($de ? 'de' : 'us') . '/guide/iphone/iph3d1110d4/ios',
    'google-calendar' => "https://support.google.com/calendar/answer/37100?hl=$lang",
    'outlook' => 'https://support.microsoft.com/en-us/outlook/import-or-subscribe-to-a-calendar-in-outlook-com-or-outlook-on-the-web',
];
$url = static fn($slug, $code) => 'guide.php?topic=' . $slug . '&lang=' . $code;
$h = static fn($s) => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$canonical = $siteBase . '/' . $url($topic, $lang);
$main = './?lang=' . $lang;
$planner = $main . '#planner';
$zone = new DateTimeZone('Europe/Berlin');
$today = new DateTimeImmutable('today', $zone);
$phase = $topic === 'blue-hour' ? 'blue_evening' : 'golden_evening';
$example = \LightHours\LightPhases::forDay($today, 53.0793, 8.8017, [$phase], $zone)[0] ?? null;
$caption = $phase === 'blue_evening' ? ($de ? 'Blaue Stunde am Abend' : 'Evening blue hour') : ($de ? 'Goldene Stunde am Abend' : 'Evening golden hour');
if ($uiNoIndex) header('X-Robots-Tag: noindex, nofollow');
header('Vary: Accept-Language', false);
header('Cache-Control: private, no-cache');
header('Content-Security-Policy: default-src \'self\'; connect-src \'none\'; frame-ancestors \'none\'; base-uri \'none\'; form-action \'none\'');
?>
<!doctype html>
<html lang="<?= $lang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $h($title) ?> · LightHours</title>
<meta name="description" content="<?= $h($intro) ?>">
<link rel="canonical" href="<?= $h($canonical) ?>">
<?php foreach (['de','en','x-default'] as $alt): ?>
<link rel="alternate" hreflang="<?= $alt ?>" href="<?= $h($siteBase . '/' . $url($topic, $alt === 'de' ? 'de' : 'en')) ?>">
<?php endforeach; ?>
<meta property="og:type" content="article">
<meta property="og:url" content="<?= $h($canonical) ?>">
<meta property="og:title" content="<?= $h($title) ?> · LightHours">
<meta property="og:description" content="<?= $h($intro) ?>">
<meta property="og:image" content="<?= $h($siteBase) ?>/assets/lh-next/social-<?= $lang ?>.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= $assetBase ?>favicon.svg">
<script src="<?= $assetBase ?>theme-init.js"></script>
<?php if (\LightHoursSite\Pageview::configured()): ?><script defer src="<?= $assetBase ?>privacy.js?v=2"></script><?php endif; ?>
<link rel="stylesheet" href="<?= $assetBase ?>style.css?v=<?= \LightHoursSite\STYLE_VERSION ?>">
</head>
<body>
<header class="wrap legal-header">
<a class="brand" href="<?= $main ?>"><img src="<?= $assetBase ?>mark.svg" width="34" height="34" alt="">lighthours<span class="brand-dot">.</span></a>
<nav class="legal-links" aria-label="<?= $de ? 'Sprache' : 'Language' ?>">
<?php foreach (['de'=>'Deutsch','en'=>'English'] as $code=>$label): ?>
<a href="<?= $h($url($topic,$code)) ?>" lang="<?= $code ?>" <?= $code===$lang ? 'aria-current="page"' : '' ?>><?= $label ?></a>
<?php endforeach; ?>
</nav></header>
<main class="wrap guide">
<div class="guide-head">
<div>
<a class="eyebrow" href="<?= $main ?>#guides">← <?= $de ? 'RATGEBER' : 'GUIDES' ?></a>
<h1><?= $h($title) ?></h1>
<p><?= $h($intro) ?></p>
<a class="button" href="<?= $planner ?>"><?= $de ? 'Licht für meinen Ort planen' : 'Plan for my location' ?> →</a>
</div>
<aside class="guide-photo">
<picture>
<source type="image/avif" srcset="<?= $assetBase ?>landscape-800.avif">
<img src="<?= $assetBase ?>landscape-800.webp" width="800" height="533" alt="">
</picture>
<?php if ($example): ?>
<div><span>Bremen · <?= $today->format($de ? 'd.m.Y' : 'd M Y') ?></span>
<strong><?= $caption ?></strong>
<time datetime="<?= $today->setTimestamp($example['start'])->format(DATE_ATOM) ?>"><?= $today->setTimestamp($example['start'])->format('H:i') ?> – <?= $today->setTimestamp($example['end'])->format('H:i') ?></time>
<small><?= $de ? 'Ortszeit · Beispiel für heute' : 'Local time · Today’s example' ?></small></div>
<?php endif; ?>
</aside></div>
<article>
<?php $n=0; foreach (array_slice($article,3) as $heading=>$body): ?>
<section><span aria-hidden="true">0<?= ++$n ?></span><div><h2><?= $h($heading) ?></h2><p><?= $h($body) ?></p></div></section>
<?php endforeach; ?>
<?php if (isset($links[$topic])): ?><a class="text-link" href="<?= $h($links[$topic]) ?>" rel="noreferrer"><?= $de ? 'Anleitung beim Anbieter' : 'Read the provider’s guide' ?> ↗</a><?php endif; ?>
<a class="button" href="<?= $planner ?>"><?= $de ? 'Zum Kalenderplaner' : 'Open planner' ?> →</a>
</article>
<nav class="guide-links" aria-label="<?= $de ? 'Weitere Ratgeber' : 'More guides' ?>">
<?php foreach ($guides as $slug=>$texts): if ($slug===$topic) continue; ?>
<a href="<?= $h($url($slug,$lang)) ?>"><?= $h($texts[$lang][0]) ?> →</a>
<?php endforeach; ?>
</nav></main>
<footer class="wrap legal-links legal-footer">
<a href="<?= $main ?>"><?= $de ? 'Startseite' : 'Home' ?></a>
<a href="lh-datenschutz.php?lang=<?= $lang ?>"><?= $de ? 'Datenschutz' : 'Privacy' ?></a>
<a href="impressum.php?lang=<?= $lang ?>"><?= $de ? 'Impressum' : 'Legal notice' ?></a>
<a href="https://unsplash.com/photos/1Z2niiBPg5A" rel="noreferrer">v2osk / Unsplash</a>
</footer></body></html>
<?php
if (!$uiNoIndex) \LightHoursSite\Pageview::schedule();
