<?php
/**
 * Back Office JSON API Endpoint
 * Handles dashboard refresh, CRUD actions, approvals, settings, and connection tests.
 */

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!AuthService::isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized: กรุณาเข้าสู่ระบบใหม่']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = file_get_contents('php://input');
$jsonBody = $rawBody ? json_decode($rawBody, true) : null;
$input = is_array($jsonBody) ? $jsonBody : $_POST;

$action = $_GET['action'] ?? ($input['action'] ?? '');
$user = AuthService::currentUser();
$actor = $user['name'] ?? 'Super Admin';

if ($method !== 'GET') {
    $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? '');
    if (!AuthService::verifyCsrfToken($csrf)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }
}

$service = new BackofficeDataService();

switch ($action) {
    case 'upload_store_image':
        if ($method !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
            break;
        }
        if (empty($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errCode = $_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE;
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'กรุณาเลือกไฟล์รูปภาพที่ถูกต้อง (code: ' . $errCode . ')']);
            break;
        }
        $file = $_FILES['image'];
        if ($file['size'] > 5 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ขนาดไฟล์ต้องไม่เกิน 5 MB']);
            break;
        }
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;
        $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : ($file['type'] ?? '');
        if ($finfo) {
            finfo_close($finfo);
        }
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];
        if (!isset($allowed[$mime])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'รองรับเฉพาะไฟล์ JPG, PNG, WEBP, GIF เท่านั้น']);
            break;
        }
        if (!is_dir(GOGO_UPLOAD_DIR)) {
            @mkdir(GOGO_UPLOAD_DIR, 0775, true);
        }
        $ext = $allowed[$mime];
        $filename = 'store_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destPath = GOGO_UPLOAD_DIR . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $destPath) && !@copy($file['tmp_name'], $destPath)) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'ไม่สามารถบันทึกไฟล์ลง ' . GOGO_UPLOAD_REL_PATH . ' ได้']);
            break;
        }
        @chmod($destPath, 0644);
        $relPath = GOGO_UPLOAD_REL_PATH . '/' . $filename;
        $publicUrl = gogo_url($relPath);
        $storeId = trim((string)($input['store_id'] ?? $_POST['store_id'] ?? ''));
        $updatedData = null;
        if ($storeId !== '') {
            $service->updateStoreCoverImage($storeId, $publicUrl, $actor);
            $updatedData = $service->getAllData();
        }
        echo json_encode([
            'ok' => true,
            'url' => $publicUrl,
            'path' => $relPath,
            'filename' => $filename,
            'data' => $updatedData,
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'state':
        echo json_encode(['ok' => true, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'approve_store':
        $id = (string)($input['id'] ?? '');
        if ($id === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing store id']);
            break;
        }
        $res = $service->approveStore($id, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'reject_store':
        $id = (string)($input['id'] ?? '');
        if ($id === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing store id']);
            break;
        }
        $res = $service->rejectStore($id, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'toggle_store_live':
        $id = (string)($input['id'] ?? '');
        $res = $service->toggleStoreLive($id, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'set_store_live':
        $id = (string)($input['id'] ?? '');
        $liveStatus = (string)($input['live_status'] ?? 'online');
        if ($id === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing store id']);
            break;
        }
        $res = $service->setStoreLiveStatus($id, $liveStatus, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'create_store':
        $res = $service->createStore($input, $actor);
        if (!$res['ok']) {
            http_response_code(400);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'update_store':
        $id = (string)($input['id'] ?? '');
        if ($id === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing store id']);
            break;
        }
        $res = $service->updateStore($id, $input, $actor);
        if (!$res['ok']) {
            http_response_code(400);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'delete_store':
        $id = (string)($input['id'] ?? '');
        if ($id === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Missing store id']);
            break;
        }
        $res = $service->deleteStore($id, $actor);
        if (!$res['ok']) {
            http_response_code(400);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'create_user':
        $res = $service->createUser($input, $actor);
        if (!$res['ok']) {
            http_response_code(400);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'toggle_user_status':
        $id = (string)($input['id'] ?? '');
        $res = $service->toggleUserStatus($id, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'create_pin_ad':
        $res = $service->createPinAd($input, $actor);
        if (!$res['ok']) {
            http_response_code(400);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'create_category':
        $res = $service->createCategory($input, $actor);
        if (!$res['ok']) {
            http_response_code(400);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'create_promotion':
        $res = $service->createPromotion($input, $actor);
        if (!$res['ok']) {
            http_response_code(400);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'toggle_promotion':
        $id = (string)($input['id'] ?? '');
        $res = $service->togglePromotion($id, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'resolve_report':
        $id = (string)($input['id'] ?? '');
        $resolution = (string)($input['resolution'] ?? 'remove');
        $res = $service->resolveReport($id, $resolution, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'toggle_review_status':
        $id = (string)($input['id'] ?? '');
        $res = $service->toggleReviewStatus($id, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'sync_supabase_to_mysql':
        $res = $service->syncSupabaseToMySql($actor);
        if (!$res['ok']) {
            http_response_code(400);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        }
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'save_settings':
        $res = $service->saveSettings($input, $actor);
        echo json_encode(['ok' => true, 'result' => $res, 'data' => $service->getAllData()], JSON_UNESCAPED_UNICODE);
        break;

    case 'test_supabase':
        $url = trim((string)($input['supabase_url'] ?? GOGO_SUPABASE_URL));
        $anon = trim((string)($input['supabase_anon_key'] ?? GOGO_SUPABASE_ANON_KEY));
        $svc = trim((string)($input['supabase_service_key'] ?? GOGO_SUPABASE_SERVICE_KEY));
        if (strpos($svc, '••••') !== false) {
            $saved = $service->getSettings();
            $svc = $saved['supabase_service_key'] ?? GOGO_SUPABASE_SERVICE_KEY;
        }
        $client = new SupabaseClient($url, $anon, $svc);
        echo json_encode(['ok' => true, 'connection' => $client->testConnection()], JSON_UNESCAPED_UNICODE);
        break;

    case 'test_mysql':
        $saved = $service->getSettings();
        $host = trim((string)($input['mysql_host'] ?? $saved['mysql_host'] ?? GOGO_MYSQL_HOST));
        $port = (int)($input['mysql_port'] ?? $saved['mysql_port'] ?? GOGO_MYSQL_PORT);
        $db = trim((string)($input['mysql_database'] ?? $saved['mysql_database'] ?? GOGO_MYSQL_DATABASE));
        $user = trim((string)($input['mysql_username'] ?? $saved['mysql_username'] ?? GOGO_MYSQL_USERNAME));
        $pw = (string)($input['mysql_password'] ?? $saved['mysql_password'] ?? GOGO_MYSQL_PASSWORD);
        if (strpos($pw, '••••') !== false) {
            $pw = $saved['mysql_password'] ?? GOGO_MYSQL_PASSWORD;
        }
        $mysqlClient = new MySqlClient($host, $port, $db, $user, $pw);
        echo json_encode(['ok' => true, 'mysql_connection' => $mysqlClient->testConnection()], JSON_UNESCAPED_UNICODE);
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Unknown action: ' . $action]);
}
