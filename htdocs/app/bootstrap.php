<?php
declare(strict_types=1);

$appConfig = require __DIR__ . '/../config/app.php';
date_default_timezone_set($appConfig['timezone'] ?? 'Asia/Kolkata');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name($appConfig['session_name'] ?? 'INDIGRAMSESSID');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $secure,
        'httponly' => true, 'samesite' => 'Lax'
    ]);
    session_start();
}
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mailer.php';
if (function_exists('ig_restore_remembered_login')) ig_restore_remembered_login();

if (!file_exists(__DIR__ . '/../config/installed.lock') && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/install/')) {
    redirect('install/');
}
