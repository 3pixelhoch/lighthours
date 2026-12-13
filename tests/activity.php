<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../lib/lh-next/CalendarActivity.php';
require_once __DIR__ . '/../lib/lh-next/UiLanguage.php';

use function LightHoursSite\activeCalendarsReadOnly;
use function LightHoursSite\chooseUiLanguage;

$dir = sys_get_temp_dir() . '/lh-' . bin2hex(random_bytes(12));
if (!mkdir($dir, 0700)) throw new RuntimeException('Could not create fixture');
$today = new DateTimeImmutable('2026-03-30 00:01:00 UTC');
$rows = [
    '2026-02-28' => "dddddddddddddddd\n",
    '2026-03-01' => "aaaaaaaaaaaaaaaa\n",
    '2026-03-29' => "aaaaaaaaaaaaaaaa\nbbbbbbbbbbbbbbbb\n",
    '2026-03-30' => "cccccccccccccccc\ninvalid\n",
];
try {
    foreach ($rows as $day => $data) file_put_contents("$dir/$day.txt", $data);
    foreach ([0 => 3, 29 => 1, 30 => 0] as $days => $expected) {
        if (activeCalendarsReadOnly($dir, $today->modify("+$days days")) !== $expected) {
            throw new RuntimeException("Unexpected active count at +$days days");
        }
    }
    foreach ($rows as $day => $data) {
        if (file_get_contents("$dir/$day.txt") !== $data) throw new RuntimeException('Counter wrote data');
    }
} finally {
    foreach (array_keys($rows) as $day) unlink("$dir/$day.txt");
    rmdir($dir);
}
$langs = ['en', 'de', 'ja'];
foreach ([[null, 'zh', 'en'], [null, 'de;q=0.1,ja-JP', 'ja'], ['de','ja','de']] as [$url,$browser,$want]) {
    if (chooseUiLanguage($url, $browser, $langs) !== $want) throw new RuntimeException('Language mismatch');
}
echo "Activity window and language selection passed.\n";
