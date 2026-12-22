<?php
/**
 * Automated New-News Mobile Push Service (FCM HTTP v1 + Supabase)
 * Detects newly published RSS articles and dispatches push notifications to mobile devices.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/SupabaseFeedService.php';
require_once __DIR__ . '/RssFeedService.php';

class NewsPushService {

    private static $stateFile = __DIR__ . '/cache/push_notified_state.json';
    private static $lockFile  = __DIR__ . '/cache/cron_news_push.lock';
    private static $defaultTokenPlaceholder = 'change_this_random_secret_token';

    /**
     * Load push configuration merged with local overrides and environment variables
     *
     * @return array
     */
    public static function getConfig(): array {
        $defaults = [
            'service_account_path'    => dirname(__DIR__) . '/config/firebase_service_account.json',
            'fcm_topic'               => 'all',
            'fcm_channel_id'          => '',
            'supabase_token_table'    => '',
            'update_breaking_news'    => false,
            'cron_secret_token'       => self::$defaultTokenPlaceholder,
            'max_per_run'             => 1,
            'max_article_age_seconds' => 7200,
            'seed_on_empty'           => true,
        ];

        $localFile = __DIR__ . '/push_config.local.php';
        if (file_exists($localFile)) {
            $loaded = require $localFile;
            if (is_array($loaded)) {
                $defaults = array_merge($defaults, $loaded);
            }
        }

        if (getenv('FIREBASE_SERVICE_ACCOUNT_PATH')) {
            $defaults['service_account_path'] = getenv('FIREBASE_SERVICE_ACCOUNT_PATH');
        }
        if (getenv('FCM_TOPIC')) {
            $defaults['fcm_topic'] = getenv('FCM_TOPIC');
        }
        if (getenv('CRON_SECRET_TOKEN')) {
            $defaults['cron_secret_token'] = getenv('CRON_SECRET_TOKEN');
        }

        return $defaults;
    }

    /**
     * Return safe diagnostic status for Admin UI (never exposes private keys or tokens)
     *
     * @return array
     */
    public static function getStatus(): array {
        $config = self::getConfig();
        $saInfo = self::readServiceAccount($config['service_account_path']);
        $state  = self::loadState();

        return [
            'service_account_ready' => $saInfo['valid'],
            'service_account_path'  => $config['service_account_path'],
            'service_account_error' => $saInfo['error'],
            'firebase_project_id'   => $saInfo['project_id'],
            'fcm_topic'             => $config['fcm_topic'],
            'supabase_token_table'  => $config['supabase_token_table'],
            'update_breaking_news'  => !empty($config['update_breaking_news']),
            'cron_token_configured' => !empty($config['cron_secret_token'])
                && $config['cron_secret_token'] !== self::$defaultTokenPlaceholder,
            'max_per_run'           => (int)$config['max_per_run'],
            'last_run_at'           => $state['last_run_at'] ?? null,
            'last_pushed_at'        => $state['last_pushed_at'] ?? null,
            'notified_count'        => count($state['notified_ids'] ?? []),
            'recent_logs'           => $state['recent_logs'] ?? [],
        ];
    }

    /**
     * Verify HTTP secret token using constant-time comparison
     *
     * @param string $providedToken
     * @return array ['ok' => bool, 'code' => int, 'error' => string]
     */
    public static function authorizeHttpToken(string $providedToken): array {
        $config = self::getConfig();
        $expected = (string)($config['cron_secret_token'] ?? '');

        if ($expected === '' || $expected === self::$defaultTokenPlaceholder) {
            return [
                'ok'    => false,
                'code'  => 503,
                'error' => 'CRON_SECRET_TOKEN is not configured in home/push_config.local.php',
            ];
        }

        if ($providedToken === '' || !hash_equals($expected, $providedToken)) {
            return [
                'ok'    => false,
                'code'  => 403,
                'error' => 'Invalid cron secret token',
            ];
        }

        return ['ok' => true, 'code' => 200, 'error' => ''];
    }

    /**
     * Main cron execution: fetch fresh feeds, find unseen recent articles, send FCM push
     *
     * @param array $options ['dry_run' => bool, 'force_test' => bool, 'seed_only' => bool, 'articles' => array|null]
     * @return array
     */
    public static function runCron(array $options = []): array {
        @set_time_limit(25);
        $dryRun    = !empty($options['dry_run']);
        $forceTest = !empty($options['force_test']);
        $seedOnly  = !empty($options['seed_only']);

        $cacheDir = dirname(self::$stateFile);
        if (!file_exists($cacheDir)) {
            @mkdir($cacheDir, 0777, true);
        }

        $lockHandle = @fopen(self::$lockFile, 'c+');
        if ($lockHandle && !@flock($lockHandle, LOCK_EX | LOCK_NB)) {
            @fclose($lockHandle);
            return [
                'success' => false,
                'status'  => 'locked',
                'message' => 'Another cron_news_push execution is currently running',
            ];
        }

        try {
            $config = self::getConfig();
            $stateExists = file_exists(self::$stateFile);
            $state = self::loadState();

            // Allow passing articles directly for unit testing without network calls
            if (isset($options['articles']) && is_array($options['articles'])) {
                $articles = RssFeedService::normalizeArticles($options['articles']);
            } elseif ($forceTest || $seedOnly) {
                // Fast cached lookup for instant test/seed without overloading shared host
                $articles = RssFeedService::getAllArticles(false, 40);
            } else {
                // Lightweight round-robin refresh: fetch at most 3 groups per cron tick (~3-5s)
                $articles = self::fetchRotatingFreshArticles($state, 3);
            }

            // Exclude emergency synthetic fallback articles from push notifications
            $realArticles = array_values(array_filter($articles, function ($art) {
                $id = (string)($art['id'] ?? '');
                return $id !== '' && strpos($id, 'emer-') !== 0;
            }));

            usort($realArticles, function ($a, $b) {
                return ((int)($b['pub_date'] ?? 0)) <=> ((int)($a['pub_date'] ?? 0));
            });

            $nowIso = date('c');

            // First-run seeding to prevent blasting old backlog to mobile devices
            if ($seedOnly || (!$stateExists && !empty($config['seed_on_empty']) && !$forceTest)) {
                $seedIds = array_map(function ($art) {
                    return (string)$art['id'];
                }, $realArticles);

                if (!$dryRun) {
                    $state['notified_ids'] = self::mergeNotifiedIds($state['notified_ids'] ?? [], $seedIds);
                    $state['last_run_at']  = $nowIso;
                    self::appendLog($state, [
                        'time'    => $nowIso,
                        'status'  => 'seeded',
                        'message' => 'Seeded ' . count($seedIds) . ' existing articles without pushing',
                    ]);
                    self::saveState($state);
                }

                return [
                    'success'       => true,
                    'status'        => 'seeded',
                    'checked_count' => count($realArticles),
                    'sent_count'    => 0,
                    'message'       => 'Seeded ' . count($seedIds) . ' baseline articles (no notifications sent on initial seed)',
                ];
            }

            if (empty($realArticles)) {
                if (!$dryRun) {
                    $state['last_run_at'] = $nowIso;
                    self::saveState($state);
                }
                return [
                    'success'       => true,
                    'status'        => 'no_articles',
                    'checked_count' => 0,
                    'sent_count'    => 0,
                    'message'       => 'No live articles retrieved',
                ];
            }

            $notifiedMap = array_flip($state['notified_ids'] ?? []);
            $maxAge = max(60, (int)($config['max_article_age_seconds'] ?? 7200));
            $nowTs = time();

            if ($forceTest) {
                $candidates = [ $realArticles[0] ];
            } else {
                $candidates = array_values(array_filter($realArticles, function ($art) use ($notifiedMap, $nowTs, $maxAge) {
                    $id = (string)($art['id'] ?? '');
                    if ($id === '' || isset($notifiedMap[$id])) {
                        return false;
                    }
                    $pubDate = (int)($art['pub_date'] ?? 0);
                    return $pubDate <= 0 || ($nowTs - $pubDate) <= $maxAge;
                }));
            }

            $maxPerRun = $forceTest ? 1 : max(1, (int)($config['max_per_run'] ?? 1));
            $toSend = array_slice($candidates, 0, $maxPerRun);

            if (empty($toSend)) {
                if (!$dryRun) {
                    $state['last_run_at'] = $nowIso;
                    self::saveState($state);
                }
                return [
                    'success'       => true,
                    'status'        => 'no_new_articles',
                    'checked_count' => count($realArticles),
                    'sent_count'    => 0,
                    'message'       => 'No unseen recent articles to notify',
                ];
            }

            if ($dryRun) {
                return [
                    'success'       => true,
                    'status'        => 'dry_run',
                    'checked_count' => count($realArticles),
                    'would_send'    => array_map(function ($a) {
                        return [
                            'id'           => $a['id'] ?? '',
                            'title'        => $a['title'] ?? '',
                            'source_label' => $a['source_label'] ?? '',
                            'group_key'    => $a['group_key'] ?? '',
                        ];
                    }, $toSend),
                    'sent_count'    => 0,
                ];
            }

            // Send push notifications via FCM v1
            $sentArticles = [];
            $errors = [];

            foreach ($toSend as $article) {
                $pushRes = self::sendArticleNotification($article, $config);
                if (!empty($pushRes['success'])) {
                    $sentArticles[] = [
                        'id'         => $article['id'],
                        'title'      => $article['title'],
                        'message_id' => $pushRes['message_id'] ?? '',
                    ];
                    $state['notified_ids'] = self::mergeNotifiedIds(
                        $state['notified_ids'] ?? [],
                        [(string)$article['id']]
                    );
                    $state['last_pushed_at'] = $nowIso;

                    if (!empty($config['update_breaking_news'])) {
                        self::syncBreakingNewsBanner($article);
                    }

                    self::appendLog($state, [
                        'time'    => $nowIso,
                        'status'  => $forceTest ? 'test_sent' : 'sent',
                        'title'   => $article['title'] ?? '',
                        'message' => $pushRes['message'] ?? 'Sent via FCM',
                    ]);
                } else {
                    $errMsg = $pushRes['error'] ?? 'Unknown FCM error';
                    $errors[] = $errMsg;
                    self::appendLog($state, [
                        'time'    => $nowIso,
                        'status'  => 'error',
                        'title'   => $article['title'] ?? '',
                        'message' => $errMsg,
                    ]);
                }
            }

            $state['last_run_at'] = $nowIso;
            self::saveState($state);

            return [
                'success'       => empty($errors) && !empty($sentArticles),
                'status'        => !empty($sentArticles) ? 'sent' : 'error',
                'checked_count' => count($realArticles),
                'sent_count'    => count($sentArticles),
                'articles'      => $sentArticles,
                'errors'        => $errors,
                'message'       => !empty($sentArticles)
                    ? 'Sent ' . count($sentArticles) . ' notification(s) via FCM'
                    : ('Failed to send notification: ' . implode('; ', $errors)),
            ];
        } finally {
            if ($lockHandle) {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
        }
    }

    /**
     * Send an article notification via Firebase Cloud Messaging HTTP v1 API
     *
     * @param array $article
     * @param array|null $config
     * @return array ['success' => bool, 'message_id' => string, 'message' => string, 'error' => string]
     */
    public static function sendArticleNotification(array $article, ?array $config = null): array {
        $config = $config ?? self::getConfig();
        $payloadBase = self::buildFcmMessagePayload($article, $config);
        $targets = self::resolveTargets($config);

        return self::dispatchFcmPayload($payloadBase, $targets, $config);
    }

    /**
     * Send a custom push notification from Admin Push Studio (to a Topic or single Device Token)
     *
     * @param array $input ['title', 'body', 'image', 'link', 'article_id', 'group_key', 'target_type', 'target_value', 'sync_breaking_news']
     * @return array
     */
    public static function sendCustomPush(array $input): array {
        $title = trim((string)($input['title'] ?? ''));
        $body  = trim((string)($input['body'] ?? ''));
        if ($title === '' || $body === '') {
            return ['success' => false, 'error' => 'กรุณากรอกทั้งหัวข้อ (Title) และข้อความแจ้งเตือน (Body)'];
        }

        $config = self::getConfig();
        $targetType  = ($input['target_type'] ?? 'topic') === 'token' ? 'token' : 'topic';
        $targetValue = trim((string)($input['target_value'] ?? ''));
        if ($targetType === 'topic' && $targetValue === '') {
            $targetValue = trim((string)($config['fcm_topic'] ?? 'all'));
        }
        if ($targetValue === '') {
            return ['success' => false, 'error' => 'กรุณาระบุชื่อ Topic หรือ Device Token ปลายทาง'];
        }

        $image     = trim((string)($input['image'] ?? ''));
        $link      = trim((string)($input['link'] ?? ''));
        $articleId = trim((string)($input['article_id'] ?? ''));
        $groupKey  = trim((string)($input['group_key'] ?? 'tech-business'));
        $baseUrl   = defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://www.pongploydev.xyz/TechThaiNews';
        $detailUrl = trim((string)($input['detail_url'] ?? ''));
        if ($detailUrl === '') {
            $detailUrl = $articleId !== ''
                ? ($baseUrl . '/news_detail.php?id=' . urlencode($articleId) . '&group=' . urlencode($groupKey))
                : ($link !== '' ? $link : $baseUrl . '/');
        }

        $notification = [
            'title' => mb_strlen($title, 'UTF-8') > 120 ? mb_substr($title, 0, 117, 'UTF-8') . '...' : $title,
            'body'  => mb_strlen($body, 'UTF-8') > 240 ? mb_substr($body, 0, 237, 'UTF-8') . '...' : $body,
        ];
        if ($image !== '' && stripos($image, 'https://') === 0) {
            $notification['image'] = $image;
        }

        $androidNotification = ['sound' => 'default'];
        $channelId = trim((string)($config['fcm_channel_id'] ?? ''));
        if ($channelId !== '') {
            $androidNotification['channel_id'] = $channelId;
        }

        $payloadBase = [
            'notification' => $notification,
            'data' => [
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                'type'         => $articleId !== '' ? 'news_article' : 'manual_broadcast',
                'article_id'   => $articleId,
                'group_key'    => $groupKey,
                'title'        => $title,
                'body'         => $body,
                'source_label' => 'TechThaiNews',
                'link'         => $link !== '' ? $link : $detailUrl,
                'detail_url'   => $detailUrl,
                'image'        => $image,
                'video_url'    => '',
            ],
            'android' => [
                'priority'     => 'high',
                'notification' => $androidNotification,
            ],
            'apns' => [
                'headers' => ['apns-priority' => '10'],
                'payload' => ['aps' => ['sound' => 'default', 'mutable-content' => 1]],
            ],
        ];

        $targets = [[$targetType => $targetValue]];
        $res = self::dispatchFcmPayload($payloadBase, $targets, $config);

        $state = self::loadState();
        $nowIso = date('c');
        if (!empty($res['success'])) {
            $state['last_pushed_at'] = $nowIso;
            self::appendLog($state, [
                'time'    => $nowIso,
                'status'  => 'manual_sent',
                'title'   => $title,
                'message' => "Target {$targetType}: {$targetValue} (" . ($res['message_id'] ?: 'OK') . ")",
            ]);
            if (!empty($input['sync_breaking_news'])) {
                $settings = SupabaseFeedService::getAppSettings();
                if (is_array($settings)) {
                    $settings['breaking_news_active'] = true;
                    $settings['breaking_news_text']   = $title . ' • ' . $body;
                    $settings['breaking_news_url']    = $link !== '' ? $link : $detailUrl;
                    SupabaseFeedService::updateAppSettings($settings);
                }
            }
        } else {
            self::appendLog($state, [
                'time'    => $nowIso,
                'status'  => 'error',
                'title'   => $title,
                'message' => $res['error'] ?? 'Manual push failed',
            ]);
        }
        self::saveState($state);

        return $res;
    }

    /**
     * Dispatch a prepared FCM v1 payload to one or more targets
     */
    private static function dispatchFcmPayload(array $payloadBase, array $targets, array $config): array {
        $saInfo = self::readServiceAccount($config['service_account_path'] ?? '');
        if (!$saInfo['valid']) {
            return ['success' => false, 'error' => $saInfo['error']];
        }

        if (empty($targets)) {
            return ['success' => false, 'error' => 'No fcm_topic or device tokens configured'];
        }

        $tokenRes = self::fetchGoogleAccessToken($saInfo['data']);
        if (empty($tokenRes['access_token'])) {
            return ['success' => false, 'error' => $tokenRes['error'] ?? 'Failed to get OAuth2 access token'];
        }

        $accessToken = $tokenRes['access_token'];
        $projectId   = $saInfo['project_id'];
        $endpoint    = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($projectId) . '/messages:send';
        $lastMessageId = '';
        $sentCount = 0;
        $errors = [];

        foreach ($targets as $target) {
            $body = ['message' => array_merge($target, $payloadBase)];
            $res  = self::httpPostJson($endpoint, $body, [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json',
            ]);

            if ($res['code'] >= 200 && $res['code'] < 300) {
                $sentCount++;
                $lastMessageId = $res['data']['name'] ?? '';
            } else {
                $errDetail = $res['data']['error']['message'] ?? ($res['error'] ?: ('HTTP ' . $res['code']));
                $errors[] = $errDetail;
            }
        }

        if ($sentCount > 0) {
            return [
                'success'    => true,
                'message_id' => $lastMessageId,
                'message'    => "Delivered to {$sentCount} target(s)",
            ];
        }

        return [
            'success' => false,
            'error'   => implode('; ', $errors) ?: 'FCM request failed',
        ];
    }

    /**
     * Build FCM v1 message payload (excluding target key 'topic' or 'token')
     *
     * @param array $article
     * @return array
     */
    public static function buildFcmMessagePayload(array $article, array $config = []): array {
        $sourceLabel = trim((string)($article['source_label'] ?? 'TechThaiNews'));
        $title       = trim((string)($article['title'] ?? 'มีข่าวใหม่'));
        $articleId   = (string)($article['id'] ?? '');
        $groupKey    = (string)($article['group_key'] ?? 'tech-business');
        $link        = (string)($article['link'] ?? '');
        $image       = (string)($article['image'] ?? '');
        $videoUrl    = (string)($article['video_url'] ?? '');

        $baseUrl   = defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://www.pongploydev.xyz/TechThaiNews';
        $detailUrl = $baseUrl . '/news_detail.php?id=' . urlencode($articleId) . '&group=' . urlencode($groupKey);

        $notification = [
            'title' => $sourceLabel,
            'body'  => mb_strlen($title, 'UTF-8') > 140 ? mb_substr($title, 0, 137, 'UTF-8') . '...' : $title,
        ];
        if (!empty($image) && stripos($image, 'https://') === 0) {
            $notification['image'] = $image;
        }

        $androidNotification = [
            'sound' => 'default',
        ];
        $channelId = trim((string)($config['fcm_channel_id'] ?? ''));
        if ($channelId !== '') {
            $androidNotification['channel_id'] = $channelId;
        }

        return [
            'notification' => $notification,
            'data' => [
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                'type'         => 'news_article',
                'article_id'   => $articleId,
                'group_key'    => $groupKey,
                'title'        => $title,
                'source_label' => $sourceLabel,
                'link'         => $link,
                'detail_url'   => $detailUrl,
                'image'        => $image,
                'video_url'    => $videoUrl,
            ],
            'android' => [
                'priority'     => 'high',
                'notification' => $androidNotification,
            ],
            'apns' => [
                'headers' => [
                    'apns-priority' => '10',
                ],
                'payload' => [
                    'aps' => [
                        'sound'           => 'default',
                        'mutable-content' => 1,
                    ],
                ],
            ],
        ];
    }

    /**
     * Resolve FCM targets (topic and/or Supabase stored device tokens)
     */
    private static function resolveTargets(array $config): array {
        $targets = [];

        $topic = trim((string)($config['fcm_topic'] ?? ''));
        if ($topic !== '') {
            $targets[] = ['topic' => $topic];
        }

        $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($config['supabase_token_table'] ?? ''));
        if ($table !== '') {
            $res = SupabaseFeedService::request($table . '?select=token,fcm_token&limit=500', 'GET');
            if ($res['code'] >= 200 && $res['code'] < 300 && is_array($res['data'])) {
                foreach ($res['data'] as $row) {
                    $tok = trim((string)($row['fcm_token'] ?? $row['token'] ?? ''));
                    if ($tok !== '') {
                        $targets[] = ['token' => $tok];
                    }
                }
            }
        }

        return $targets;
    }

    /**
     * Update Supabase public.app_settings breaking_news banner with latest pushed article
     */
    private static function syncBreakingNewsBanner(array $article): void {
        $settings = SupabaseFeedService::getAppSettings();
        if (!is_array($settings)) {
            return;
        }
        $settings['breaking_news_active'] = true;
        $settings['breaking_news_text']   = trim(($article['source_label'] ?? 'TechThaiNews') . ' : ' . ($article['title'] ?? ''));
        $settings['breaking_news_url']    = $article['link'] ?? '';
        SupabaseFeedService::updateAppSettings($settings);
    }

    /**
     * Read and validate Firebase Service Account JSON
     */
    private static function readServiceAccount(string $path): array {
        if ($path === '' || !file_exists($path)) {
            return [
                'valid'      => false,
                'project_id' => '',
                'data'       => null,
                'error'      => 'Firebase Service Account JSON not found at: ' . $path,
            ];
        }

        $raw = @file_get_contents($path);
        $data = $raw ? json_decode($raw, true) : null;
        if (!is_array($data) || empty($data['client_email']) || empty($data['private_key']) || empty($data['project_id'])) {
            return [
                'valid'      => false,
                'project_id' => '',
                'data'       => null,
                'error'      => 'Invalid Firebase Service Account JSON (missing client_email, private_key, or project_id)',
            ];
        }

        return [
            'valid'      => true,
            'project_id' => $data['project_id'],
            'data'       => $data,
            'error'      => '',
        ];
    }

    /**
     * Generate signed RS256 JWT and exchange for Google OAuth2 access token
     */
    private static function fetchGoogleAccessToken(array $serviceAccount): array {
        $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $now    = time();
        $claims = self::base64UrlEncode(json_encode([
            'iss'   => $serviceAccount['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ]));

        $key = @openssl_pkey_get_private($serviceAccount['private_key']);
        if (!$key) {
            return ['access_token' => '', 'error' => 'Invalid RSA private_key in Firebase Service Account JSON'];
        }

        $signature = '';
        $signed = @openssl_sign($header . '.' . $claims, $signature, $key, OPENSSL_ALGO_SHA256);
        if (!$signed) {
            return ['access_token' => '', 'error' => 'Failed to sign JWT with OpenSSL'];
        }

        $jwt = $header . '.' . $claims . '.' . self::base64UrlEncode($signature);

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, 'grant_type=urn:ietf:params:oauth:grant-type:jwt-bearer&assertion=' . $jwt);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['access_token' => '', 'error' => 'OAuth2 cURL error: ' . $err];
        }

        $decoded = json_decode($raw, true);
        if (empty($decoded['access_token'])) {
            return ['access_token' => '', 'error' => $decoded['error_description'] ?? $decoded['error'] ?? 'OAuth2 token missing'];
        }

        return ['access_token' => $decoded['access_token'], 'error' => ''];
    }

    private static function httpPostJson(string $url, array $payload, array $headers): array {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        return [
            'code'  => $code,
            'data'  => $raw ? json_decode($raw, true) : null,
            'error' => $err,
        ];
    }

    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function loadState(): array {
        if (!file_exists(self::$stateFile)) {
            return [
                'notified_ids'   => [],
                'last_run_at'    => null,
                'last_pushed_at' => null,
                'recent_logs'    => [],
            ];
        }
        $raw = @file_get_contents(self::$stateFile);
        $data = $raw ? json_decode($raw, true) : null;
        return is_array($data) ? $data : [
            'notified_ids'   => [],
            'last_run_at'    => null,
            'last_pushed_at' => null,
            'recent_logs'    => [],
        ];
    }

    private static function saveState(array $state): void {
        @file_put_contents(
            self::$stateFile,
            json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    private static function mergeNotifiedIds(array $existing, array $newIds): array {
        $merged = array_values(array_unique(array_merge($newIds, $existing)));
        return array_slice($merged, 0, 300);
    }

    /**
     * Refresh a small rotating batch of feed groups per cron run to keep shared-host CPU/EP low
     */
    private static function fetchRotatingFreshArticles(array &$state, int $groupsPerTick = 3): array {
        $groups = SupabaseFeedService::getFeedGroups(true);
        if (empty($groups)) {
            $groups = SupabaseFeedService::getDefaultFeedGroups();
        }
        $totalGroups = count($groups);
        if ($totalGroups === 0) {
            return RssFeedService::getAllArticles(false, 40);
        }

        $cursor = (int)($state['group_cursor'] ?? 0) % $totalGroups;
        $batch = [];
        for ($i = 0; $i < min($groupsPerTick, $totalGroups); $i++) {
            $idx = ($cursor + $i) % $totalGroups;
            $gKey = $groups[$idx]['key'] ?? '';
            if ($gKey !== '') {
                try {
                    $arts = RssFeedService::getGroupArticles($gKey, true, 2);
                    if (is_array($arts)) {
                        $batch = array_merge($batch, $arts);
                    }
                } catch (\Throwable $e) {}
            }
        }
        $state['group_cursor'] = ($cursor + $groupsPerTick) % $totalGroups;

        if (empty($batch)) {
            return RssFeedService::getAllArticles(false, 40);
        }

        return RssFeedService::normalizeArticles($batch);
    }

    private static function appendLog(array &$state, array $entry): void {
        $logs = $state['recent_logs'] ?? [];
        array_unshift($logs, $entry);
        $state['recent_logs'] = array_slice($logs, 0, 20);
    }
}
