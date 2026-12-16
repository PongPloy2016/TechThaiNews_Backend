<?php
require_once __DIR__ . '/bootstrap.php';

if (AuthService::isAuthenticated()) {
    $svc = new BackofficeDataService();
    $svc->addAuditLog(AuthService::currentUser()['name'] ?? 'Admin', 'ออกจากระบบ Back Office');
}
AuthService::logout();
header('Location: ' . gogo_url('login'));
exit;
