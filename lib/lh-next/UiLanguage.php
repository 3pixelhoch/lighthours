<?php
declare(strict_types=1);
namespace LightHoursSite;

/** UI only: explicit selection, weighted browser preferences, then English. */
function chooseUiLanguage(?string $requested, string $acceptLanguage, array $available): string
{
    $normalize = static fn(string $tag): string => strtolower(explode('-', str_replace('_', '-', trim($tag)))[0]);
    if ($requested !== null && trim($requested) !== '') {
        $code = $normalize($requested);
        return in_array($code, $available, true) ? $code : 'en';
    }
    $preferences = [];
    foreach (explode(',', $acceptLanguage) as $position => $entry) {
        $parts = explode(';', trim($entry));
        if (!preg_match('/\A(?:[A-Za-z]{2,8}(?:-[A-Za-z0-9]{1,8})*|\*)\z/', $parts[0])) continue;
        $quality = 1.0;
        foreach (array_slice($parts, 1) as $parameter) {
            if (preg_match('/\Aq\s*=\s*(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)\z/i', trim($parameter), $match)) $quality = (float) $match[1];
            elseif (preg_match('/\Aq\s*=/i', trim($parameter))) $quality = 0;
        }
        $code = $normalize($parts[0]);
        if ($quality > 0 && in_array($code, $available, true)) $preferences[] = ['code'=>$code,'q'=>$quality,'position'=>$position];
    }
    usort($preferences, static fn(array $a,array $b): int => ($b['q'] <=> $a['q']) ?: ($a['position'] <=> $b['position']));
    return $preferences[0]['code'] ?? 'en';
}
