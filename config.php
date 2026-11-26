<?php
declare(strict_types=1);

if (ob_get_level() === 0) {
    ob_start();
}

$securityCandidates = [
    __DIR__ . '/security.php',
    __DIR__ . '/api/security.php',
];

foreach ($securityCandidates as $secFile) {
    if (is_file($secFile)) {
        require_once $secFile;
        break;
    }
}

if (function_exists('applySecurityHeaders')) {
    applySecurityHeaders();
}

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(200);
    }
    exit;
}

$host = '127.0.0.1';
$db_name = 'court_case_db';
$username = 'root';
$password = '';

try {
    $dsn = "mysql:host={$host};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    if (function_exists('sendJsonError')) {
        sendJsonError(500, 'Database connection failed: ' . $e->getMessage(), $e);
    }

    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}