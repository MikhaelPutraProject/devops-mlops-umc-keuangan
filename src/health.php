<?php
// src/health.php
// Healthcheck endpoint untuk Docker & monitoring CI/CD
require_once __DIR__ . '/config/env.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$db_host = env('DB_HOST', '127.0.0.1');
$db_port = env('DB_PORT', '3306');
$db_name = env('DB_NAME', 'db_umc_keuangan');
$db_user = env('DB_USER', 'root');
$db_pass = env('DB_PASS', '');

$version_file = dirname(__DIR__) . '/VERSION';
$app_version = is_file($version_file) ? trim((string)file_get_contents($version_file)) : '1.0.0';
if ($app_version === '') {
    $app_version = '1.0.0';
}

try {
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 3,
    ]);
    $pdo->query('SELECT 1');

    http_response_code(200);
    echo json_encode([
        'status'    => 'ok',
        'version'   => $app_version,
        'database'  => 'connected',
        'timestamp' => gmdate('c'),
    ]);
} catch (Throwable $e) {
    error_log('Healthcheck DB Error: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode([
        'status'    => 'error',
        'version'   => $app_version,
        'database'  => 'disconnected',
        'timestamp' => gmdate('c'),
    ]);
}
