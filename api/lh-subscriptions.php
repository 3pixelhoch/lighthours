<?php
declare(strict_types=1);

use LightHoursSite\Subscriptions;
use LightHoursSite\SubscriptionError;

ini_set('display_errors', '0');
require_once __DIR__.'/../lib/lh-next/engine/bootstrap.php';
require_once __DIR__.'/../lib/lh-next/Subscriptions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        throw new SubscriptionError('method', 405);
    }
    $origin = (Subscriptions::local() ? 'http://' : 'https://').($_SERVER['HTTP_HOST'] ?? '');
    if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
        throw new SubscriptionError('origin', 403);
    }
    if (!Subscriptions::enabled()) throw new SubscriptionError('unavailable', 503);
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        throw new SubscriptionError('type', 415);
    }
    $raw = file_get_contents('php://input', false, null, 0, 4097);
    if (strlen($raw) > 4096) throw new SubscriptionError('size', 413);
    $body = json_decode($raw, true, 6);
    if (!is_array($body)) throw new SubscriptionError('invalid', 422);
    if (!Subscriptions::local()) {
        $creating = ($body['action'] ?? '') === 'create';
        if (!LightHours\RateLimit::allow($creating ? 'lh_create' : 'lh_edit', $creating ? 30 : 240, 3600)) {
            throw new SubscriptionError('limit', 429);
        }
    }
    echo json_encode((new Subscriptions())->manage($body), JSON_THROW_ON_ERROR);
} catch (SubscriptionError $e) {
    http_response_code($e->getCode());
    echo json_encode(['error'=>$e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(503);
    echo '{"error":"unavailable"}';
}
