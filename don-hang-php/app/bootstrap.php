<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Ho_Chi_Minh');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

require_once __DIR__ . '/Support/Helpers.php';
require_once __DIR__ . '/Support/Database.php';
require_once __DIR__ . '/Services/AuthService.php';
require_once __DIR__ . '/Services/OrderService.php';
require_once __DIR__ . '/Services/CatalogService.php';
require_once __DIR__ . '/Services/ReportService.php';
require_once __DIR__ . '/Controllers/WebController.php';
