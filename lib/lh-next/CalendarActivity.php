<?php
declare(strict_types=1);

namespace LightHoursSite;

/** Read the existing daily hashes without changing, creating or pruning files. */
function activeCalendarsReadOnly(string $directory, ?\DateTimeImmutable $now = null): ?int
{
    if ($directory === '' || !is_dir($directory) || !is_readable($directory)) {
        return null;
    }
    $today = ($now ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
        ->setTimezone(new \DateTimeZone('UTC'))->setTime(0, 0);
    $seen = [];
    for ($day = 0; $day < 30; $day++) {
        $file = rtrim($directory, '/') . '/' . $today->modify("-{$day} days")->format('Y-m-d') . '.txt';
        if (!is_file($file)) {
            continue;
        }
        $contents = @file_get_contents($file);
        if ($contents === false) {
            return null;
        }
        foreach (preg_split('/\R/', $contents) as $hash) {
            $hash = trim($hash);
            if (preg_match('/\A[a-f0-9]{16}\z/', $hash)) {
                $seen[$hash] = true;
            }
        }
    }
    return count($seen);
}
