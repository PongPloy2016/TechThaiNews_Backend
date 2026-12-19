<?php
/**
 * Mobile Push Notification & Cron Configuration Template
 * Copy this file to home/push_config.local.php (gitignored) and fill in your settings.
 */

return [
    // Path to Firebase Admin SDK Service Account JSON downloaded from Firebase Console
    // (Project Settings -> Service accounts -> Generate new private key)
    'service_account_path' => dirname(__DIR__) . '/config/firebase_service_account.json',

    // Default FCM topic that your mobile app subscribes to (e.g. 'all', 'news', 'breaking_news')
    'fcm_topic' => 'all',

    // Optional: Android notification channel ID (leave '' to use the app's default FCM channel)
    'fcm_channel_id' => '',

    // Optional: Supabase table holding per-device FCM tokens (leave '' to use FCM topic only)
    // Expected columns: token (or fcm_token)
    'supabase_token_table' => '',

    // Optional: Also update public.app_settings breaking_news_* when pushing a new article
    'update_breaking_news' => false,

    // Secret token required when triggering cron_news_push.php over HTTP (?token=...)
    // Generate a long random string before using HTTP cron
    'cron_secret_token' => 'change_this_random_secret_token',

    // Max push notifications sent per cron execution (prevents flooding users)
    'max_per_run' => 1,

    // Only notify articles published within the last N seconds (7200 = 2 hours)
    'max_article_age_seconds' => 7200,

    // On the very first run (when state file doesn't exist yet), mark current articles as seen without pushing
    'seed_on_empty' => true,
];
