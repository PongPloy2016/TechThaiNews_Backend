<?php
/**
 * Gold Gold Help BeCare - Back Office Router
 * Routes /, /admin, /login, /logout, /api/backoffice -> Modular Back Office System
 */

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$queryString = $_SERVER['QUERY_STRING'] ?? '';

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$scriptDir = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
if ($scriptDir !== '' && strpos($requestPath, $scriptDir) === 0) {
    $routePath = substr($requestPath, strlen($scriptDir));
} else {
    $routePath = $requestPath;
}
$routePath = '/' . trim($routePath, '/');

if ($routePath === '/login' || $queryString === 'login') {
    require __DIR__ . '/backoffice/login.php';
    exit;
}

if ($routePath === '/logout' || $queryString === 'logout') {
    require __DIR__ . '/backoffice/logout.php';
    exit;
}

if ($routePath === '/api/backoffice') {
    require __DIR__ . '/backoffice/api.php';
    exit;
}

if (preg_match('#^/legacy(/.*)?$#i', $routePath)) {
    require __DIR__ . '/index_ci_backup.php';
    exit;
}

// Default: /, /admin, /admin/* -> Gold Gold Help BeCare Back Office Dashboard
require __DIR__ . '/backoffice/index.php';
