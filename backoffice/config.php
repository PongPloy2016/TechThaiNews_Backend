<?php
/**
 * Gold Gold Help BeCare - Back Office Configuration
 */

if (date_default_timezone_get() !== 'Asia/Bangkok') {
    @date_default_timezone_set('Asia/Bangkok');
}

define('GOGO_APP_NAME', 'Gold Gold Help');
define('GOGO_APP_SUBTITLE', 'BeCare Back Office');
define('GOGO_VERSION', 'v3.0');
define('GOGO_DATA_DIR', __DIR__ . '/data');
define('GOGO_STORE_FILE', GOGO_DATA_DIR . '/store.json');
define('GOGO_SETTINGS_FILE', GOGO_DATA_DIR . '/settings.json');
define('GOGO_UPLOAD_REL_PATH', 'uploads/stores');
define('GOGO_UPLOAD_DIR', dirname(__DIR__) . '/' . GOGO_UPLOAD_REL_PATH);

// Load saved runtime settings if present
$savedSettings = [];
if (file_exists(GOGO_SETTINGS_FILE)) {
    $decodedSettings = json_decode((string)@file_get_contents(GOGO_SETTINGS_FILE), true);
    if (is_array($decodedSettings)) {
        $savedSettings = $decodedSettings;
    }
}

// Active Flutter / BeCare Supabase Project (papvuygusherfbzziyyj)
$defaultSupabaseUrl = $savedSettings['supabase_url']
    ?? (getenv('SUPABASE_URL') ?: 'https://papvuygusherfbzziyyj.supabase.co');
$defaultSupabaseAnonKey = $savedSettings['supabase_anon_key']
    ?? (getenv('SUPABASE_ANON_KEY') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InBhcHZ1eWd1c2hlcmZienppeXlqIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzE1OTAzMjcsImV4cCI6MjA4NzE2NjMyN30.YVEFgZx4H0CfHIfGORF9T_euL9FZAbh65vVaLRZnzlU');
$defaultSupabaseServiceKey = $savedSettings['supabase_service_key']
    ?? (getenv('SUPABASE_KEY') ?: '');

define('GOGO_SUPABASE_URL', rtrim((string)$defaultSupabaseUrl, '/'));
define('GOGO_SUPABASE_ANON_KEY', (string)$defaultSupabaseAnonKey);
define('GOGO_SUPABASE_SERVICE_KEY', (string)$defaultSupabaseServiceKey);

// Database Driver Mode: 'hybrid' (MySQL Local + Supabase), 'mysql', 'supabase', 'local'
define('GOGO_DB_DRIVER', $savedSettings['db_driver'] ?? (getenv('GOGO_DB_DRIVER') ?: 'hybrid'));
define('GOGO_MYSQL_HOST', $savedSettings['mysql_host'] ?? (getenv('GOGO_MYSQL_HOST') ?: '127.0.0.1'));
define('GOGO_MYSQL_PORT', (int)($savedSettings['mysql_port'] ?? (getenv('GOGO_MYSQL_PORT') ?: 3306)));
define('GOGO_MYSQL_DATABASE', $savedSettings['mysql_database'] ?? (getenv('GOGO_MYSQL_DATABASE') ?: 'gogoapp_travel_db'));
define('GOGO_MYSQL_USERNAME', $savedSettings['mysql_username'] ?? (getenv('GOGO_MYSQL_USERNAME') ?: 'root'));
define('GOGO_MYSQL_PASSWORD', $savedSettings['mysql_password'] ?? (getenv('GOGO_MYSQL_PASSWORD') !== false ? getenv('GOGO_MYSQL_PASSWORD') : 'root'));
define('GOGO_MYSQL_SOCKET', getenv('GOGO_MYSQL_SOCKET') ?: '/Applications/MAMP/tmp/mysql/mysql.sock');

// Default Super Admin credentials for Back Office Login
define('GOGO_DEFAULT_ADMIN_EMAIL', 'admin@becare.go.th');
define('GOGO_DEFAULT_ADMIN_PASSWORD', 'BeCare@2026');
define('GOGO_DEFAULT_ADMIN_NAME', 'Super Admin');

/**
 * Compute base URL path relative to current host (e.g., '/gogoApp_admin_panel' or '')
 */
function gogo_base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = rtrim(dirname($scriptName), '/');
    if (substr($dir, -11) === '/backoffice') {
        $dir = substr($dir, 0, -11);
    }
    return $dir === '/' ? '' : $dir;
}

function gogo_url(string $path = ''): string
{
    $base = gogo_base_path();
    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $cleanPath;
}
