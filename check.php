<?php
declare(strict_types=1);

// Run from a terminal only. Never expose diagnostics on a web server.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$ok = true;
function verifySetup(bool $pass, string $label): void
{
    global $ok;
    $ok = $ok && $pass;
    echo ($pass ? '[ok] ' : '[!!] ') . $label . PHP_EOL;
}
verifySetup(PHP_VERSION_ID >= 80100, 'PHP 8.1+');
verifySetup(extension_loaded('mbstring'), 'mbstring');
verifySetup(extension_loaded('curl') || (bool) ini_get('allow_url_fopen'), 'HTTP client');
verifySetup(is_file(__DIR__ . '/lib/config.php'), 'Copy lib/config.example.php to lib/config.php');
if (!$ok) exit(1);
require __DIR__ . '/lib/lh-next/engine/bootstrap.php';
verifySetup(LightHours\user_agent_configured(), 'LH_USER_AGENT has a real contact');
verifySetup(filter_var(LH_BASE_URL, FILTER_VALIDATE_URL) && str_starts_with(LH_BASE_URL, 'https://'), 'LH_BASE_URL uses HTTPS');
verifySetup(is_dir(LH_CACHE_DIR) && is_writable(LH_CACHE_DIR), 'Writable cache directory');
exit($ok ? 0 : 1);
