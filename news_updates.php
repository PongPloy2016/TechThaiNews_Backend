<?php
/**
 * Lightweight JSON Endpoint: Check for Newly Published Articles
 * Used by frontend auto-polling to show "New news available to update" notifications.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/home/config.php';
require_once __DIR__ . '/home/SupabaseFeedService.php';
require_once __DIR__ . '/home/RssFeedService.php';

$sinceId = isset($_GET['since_id']) ? trim((string)$_GET['since_id']) : '';
$sinceTs = isset($_GET['since_ts']) ? (int)$_GET['since_ts'] : 0;
$forceRefresh = !empty($_GET['refresh']);

$articles = RssFeedService::getAllArticles($forceRefresh, 40);

// Exclude synthetic emergency fallback items
$realArticles = array_values(array_filter($articles, function ($art) {
    $id = (string)($art['id'] ?? '');
    return $id !== '' && strpos($id, 'emer-') !== 0;
}));

usort($realArticles, function ($a, $b) {
    return ((int)($b['pub_date'] ?? 0)) <=> ((int)($a['pub_date'] ?? 0));
});

if (empty($realArticles)) {
    echo json_encode([
        'success'     => true,
        'has_updates' => false,
        'new_count'   => 0,
        'latest'      => null,
        'checked_at'  => time(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$newArticles = [];
if ($sinceId !== '' || $sinceTs > 0) {
    foreach ($realArticles as $art) {
        $artId = (string)($art['id'] ?? '');
        $artTs = (int)($art['pub_date'] ?? 0);

        if ($sinceId !== '' && $artId === $sinceId) {
            break;
        }
        if ($sinceTs > 0 && $artTs <= $sinceTs && $sinceId === '') {
            break;
        }
        if ($sinceTs > 0 && $artTs < $sinceTs) {
            break;
        }
        $newArticles[] = $art;
    }
}

$latest = $realArticles[0];
$latestGroup = (string)($latest['group_key'] ?? 'tech-business');
$latestImg = RssFeedService::getThumbnail($latest, 0);

echo json_encode([
    'success'     => true,
    'has_updates' => !empty($newArticles),
    'new_count'   => count($newArticles),
    'latest'      => [
        'id'           => (string)($latest['id'] ?? ''),
        'title'        => (string)($latest['title'] ?? ''),
        'source_label' => (string)($latest['source_label'] ?? 'TechThaiNews'),
        'group_key'    => $latestGroup,
        'pub_date'     => (int)($latest['pub_date'] ?? 0),
        'time_ago'     => (string)($latest['time_ago'] ?? ''),
        'image'        => $latestImg,
        'detail_url'   => 'news_detail.php?id=' . urlencode((string)($latest['id'] ?? '')) . '&group=' . urlencode($latestGroup),
    ],
    'checked_at'  => time(),
], JSON_UNESCAPED_UNICODE);
