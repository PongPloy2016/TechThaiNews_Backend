<?php
/**
 * Cronjob Entrypoint: Auto-fetch fresh RSS news & send FCM push notifications to mobile devices.
 *
 * DirectAdmin CLI Cron (recommended, every 5-15 minutes):
 *   php /home/uftxobuw/domains/pongploydev.xyz/public_html/TechThaiNews/cron_news_push.php
 *
 * Optional CLI flags:
 *   --dry-run   Inspect matching articles without sending notifications or saving state
 *   --test      Send 1 notification for the newest article immediately
 *   --seed      Record current articles as seen without sending notifications
 *
 * HTTP Cron (requires CRON_SECRET_TOKEN in home/push_config.local.php):
 *   curl -s "https://www.pongploydev.xyz/TechThaiNews/cron_news_push.php?token=YOUR_SECRET_TOKEN"
 */

if (file_exists(__DIR__ . '/config/config.php')) {
    require_once __DIR__ . '/config/config.php';
}
require_once __DIR__ . '/home/NewsPushService.php';

$isCli = (PHP_SAPI === 'cli');

if ($isCli) {
    $args = $argv ?? [];
    $options = [
        'dry_run'    => in_array('--dry-run', $args, true),
        'force_test' => in_array('--test', $args, true),
        'seed_only'  => in_array('--seed', $args, true),
    ];
} else {
    header('Content-Type: application/json; charset=utf-8');
    $providedToken = (string)($_GET['token'] ?? $_SERVER['HTTP_X_CRON_TOKEN'] ?? '');
    $auth = NewsPushService::authorizeHttpToken($providedToken);
    if (!$auth['ok']) {
        http_response_code($auth['code']);
        echo json_encode([
            'success' => false,
            'error'   => $auth['error'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $options = [
        'dry_run'    => !empty($_GET['dry_run']),
        'force_test' => !empty($_GET['test']),
        'seed_only'  => !empty($_GET['seed']),
    ];
}

$result = NewsPushService::runCron($options);
$result['timestamp'] = date('c');

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n";
