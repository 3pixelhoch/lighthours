<?php
declare(strict_types=1);
require_once __DIR__ . '/engine/bootstrap.php';
require_once __DIR__ . '/SitemapBuilder.php';
$guides = require __DIR__ . '/guides.php';
$catalog = json_decode((string) file_get_contents(__DIR__ . '/ui-catalog.json'), true, 512, JSON_THROW_ON_ERROR);
// Advance on material planner content changes, never on a file transfer alone.
$modified = gmmktime(0, 0, 0, 12, 28, 2026);
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=300');
echo \LightHoursSite\plannerSitemap(\LightHours\base_url(), array_keys($catalog), $modified, $guides);
