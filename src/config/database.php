<?php
// src/config/database.php
// Koneksi Database Menggunakan PDO dengan Prepared Statements Ketat
require_once __DIR__ . '/env.php';

$db_host = env('DB_HOST', '127.0.0.1');
$db_port = env('DB_PORT', '3306');
$db_name = env('DB_NAME', 'db_umc_keuangan');
$db_user = env('DB_USER', 'root');
$db_pass = env('DB_PASS', '');

$dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // Wajib false agar menggunakan native prepared statement (Anti SQL Injection)
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(503);
    }
    die("Terjadi gangguan koneksi ke server database. Silakan hubungi administrator.");
}
