<?php
declare(strict_types=1);
// No network. A namespaced transport captures the complete outbound request.
namespace LightHoursSite;
require __DIR__.'/../lib/lh-next/Pageview.php';
function verify(bool $ok, string $test): void {
    if (!$ok) throw new \RuntimeException($test);
}
function curl_init(string $url): object {
    verify($url === 'https://analytics.example/api/track', 'unexpected target');
    return new \stdClass();
}
function curl_setopt_array(object $client, array $options): bool {
    $client->options = $options;
    return true;
}
function curl_exec(object $client): string {
    $GLOBALS['events'][] = $client->options;
    return '{"success":true}';
}
function curl_getinfo(object $client, int $field): int { return 200; }

verify(!Pageview::configured(), 'disabled without configuration');
define('LH_BASE_URL', 'https://planner.example');
define('LH_ANALYTICS_ENDPOINT', 'https://analytics.example/api/track');
define('LH_ANALYTICS_SITE_ID', 'test-site');
putenv('LH_STAGING=0');
$base = ['HTTP_HOST'=>'planner.example','REQUEST_METHOD'=>'GET','REQUEST_URI'=>'/?lang=de&name=Synthetic',
    'REMOTE_ADDR'=>'192.0.2.4','HTTP_REFERER'=>'https://example.invalid/', 'HTTP_USER_AGENT'=>'Mozilla/5.0 Synthetic',
    'HTTP_COOKIE'=>'unused=synthetic'];
$cases = ['REQUEST_METHOD'=>['HEAD','POST'],'HTTP_HOST'=>['localhost','www.planner.example','preview.invalid'],
    'REQUEST_URI'=>['/api/lh-feed.php','/lh-calendar.php','/calendar.php','/calendar.ics','/impressum.php',
        '/lh-datenschutz.php','/backend','/assets/test.svg','/index.php'],
    'HTTP_DNT'=>['1'],'HTTP_SEC_GPC'=>['1'],'HTTP_SEC_FETCH_DEST'=>['iframe','image'],
    'HTTP_PURPOSE'=>['prefetch'], 'HTTP_SEC_PURPOSE'=>['prefetch;prerender'],'HTTP_X_MOZ'=>['prefetch'],
    'HTTP_X_REQUESTED_WITH'=>['XMLHttpRequest'],'HTTP_RANGE'=>['bytes=0-4'],
    'HTTP_USER_AGENT'=>['Googlebot','bingbot','curl/8','HeadlessChrome','WhatsApp','facebookexternalhit','']];
$n = 0;
foreach ($cases as $field=>$values) foreach ($values as $v) {
    verify(!Pageview::eligible([$field=>$v]+$base, []), $field);
    $n++;
}
verify(!Pageview::eligible($base, ['__Host-lh-optout'=>'1']), 'opt-out');
verify(Pageview::eligible(['REQUEST_URI'=>'/guide.php?lang=en&topic=outlook']+$base, []), 'guide');
verify(Pageview::eligible($base, []), 'planner');
$_SERVER = $base;
$_COOKIE = [];
$GLOBALS['events'] = [];
$status = (int)($argv[1] ?? 200);
http_response_code($status);
Pageview::schedule();
Pageview::schedule();
register_shutdown_function(static function () use ($n, $status): void {
    $events = $GLOBALS['events'];
    verify(count($events)===($status===200 ? 1 : 0), 'event count');
    foreach ($events as $opts) {
        verify(json_decode($opts[CURLOPT_POSTFIELDS],true)===['site_id'=>'test-site','type'=>'pageview',
            'hostname'=>'planner.example','pathname'=>'/gesamt'], 'fixed event');
        verify($opts[CURLOPT_HTTPHEADER]===['Content-Type: application/json','Accept: application/json']
            && $opts[CURLOPT_USERAGENT]==='Website-Aufrufzaehler/1.0'
            && !isset($opts[CURLOPT_COOKIE]) && !isset($opts[CURLOPT_REFERER]), 'no visitor headers');
    }
    echo "$n exclusions plus opt-out, planner, guide, fixed data and HTTP $status passed.\n";
});
