<?php
// src/setup_users.php
// Jalankan via CLI: php src/setup_users.php
// Akses melalui browser diblokir secara default kecuali ALLOW_SETUP_USERS=true di .env.
require_once __DIR__ . '/config/env.php';

$is_cli = (PHP_SAPI === 'cli');
$allow_web = strtolower((string)env('ALLOW_SETUP_USERS', 'false')) === 'true';

if (!$is_cli && !$allow_web) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("403 Forbidden: setup_users.php dinonaktifkan untuk akses web. Jalankan via CLI (php src/setup_users.php).\n");
}

require_once __DIR__ . '/config/database.php';

$password_default = env('DEFAULT_ADMIN_PASSWORD', 'PasswordUMC#2026');
$hash = password_hash($password_default, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("UPDATE users SET password_hash = :hash, failed_attempts = 0, locked_until = NULL WHERE username IN ('bendahara', 'ketua')");
$stmt->execute(['hash' => $hash]);

if ($is_cli) {
    echo "Setup akun berhasil! Password untuk 'bendahara' dan 'ketua' telah diperbarui.\n";
} else {
    header('Content-Type: text/html; charset=utf-8');
    echo "<h3>Setup Akun Berhasil!</h3>";
    echo "<p>Password untuk akun <b>bendahara</b> dan <b>ketua</b> telah disetel sesuai konfigurasi environment.</p>";
    echo "<p>Demi keamanan, segera set <code>ALLOW_SETUP_USERS=false</code> di file <code>.env</code>.</p>";
    echo "<a href='login.php'>Ke Halaman Login</a>";
}
