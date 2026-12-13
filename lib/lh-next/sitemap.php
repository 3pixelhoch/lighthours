<?php
declare(strict_types=1);
require_once __DIR__ . '/engine/bootstrap.php';
require_once __DIR__ . '/SitemapBuilder.php';
$guides = require __DIR__ . '/guides.php';
$catalog = json_decode((string) file_get_contents(__DIR__ . '/ui-catalog.json'), true, 512, JSON_THROW_ON_ERROR);
$modified = max((int) filemtime(__DIR__ . '/index.php'), (int) filemtime(__DIR__ . '/ui-catalog.json'));
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=300');
echo \LightHoursSite\plannerSitemap(\LightHours\base_url(), array_keys($catalog), $modified, $guides);
