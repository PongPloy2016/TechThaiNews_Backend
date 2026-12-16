<?php
/**
 * Bootstrap for Gold Gold Help BeCare Back Office
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/services/MySqlClient.php';
require_once __DIR__ . '/services/SupabaseClient.php';
require_once __DIR__ . '/services/AuthService.php';
require_once __DIR__ . '/services/BackofficeDataService.php';

AuthService::startSession();

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
