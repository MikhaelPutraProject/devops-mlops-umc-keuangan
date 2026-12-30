<?php
// src/config/security.php
// Konfigurasi Keamanan Session & Fungsi Proteksi Input/Output
require_once __DIR__ . '/env.php';

date_default_timezone_set(env('TZ', 'Asia/Jakarta'));

if (PHP_SAPI !== 'cli') {
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.cookie_secure', $is_https ? '1' : '0');

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!headers_sent()) {
        // Header Keamanan HTTP
        header("X-Frame-Options: DENY");
        header("X-Content-Type-Options: nosniff");
        header("Referrer-Policy: same-origin");
        header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
        header("Content-Security-Policy: default-src 'self' https://cdn.jsdelivr.net https://fonts.googleapis.com https://fonts.gstatic.com; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://static.cloudflareinsights.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com; img-src 'self' data: blob:;");
    }
}

// Generate CSRF Token
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validasi CSRF Token
function verify_csrf_token(?string $token): bool {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Sanitasi Output (Anti-XSS)
function e($string): string {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}

// Sanitasi CSV/Excel (Anti Formula Injection)
function csv_safe($value): string {
    $str = (string)($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}

// Validasi Format Tanggal YYYY-MM-DD
function is_valid_date(string $date): bool {
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

// Validasi Kekuatan Password (minimal 8 karakter, maks 72 byte Bcrypt, kombinasi huruf besar/kecil/angka/simbol)
function validate_password_strength(string $password): ?string {
    $len = strlen($password);
    if ($len < 8) {
        return 'Password baru minimal terdiri dari 8 karakter.';
    }
    if ($len > 72) {
        return 'Password baru maksimal 72 karakter.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return 'Password baru wajib mengandung minimal 1 huruf besar (A-Z).';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'Password baru wajib mengandung minimal 1 huruf kecil (a-z).';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password baru wajib mengandung minimal 1 angka (0-9).';
    }
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        return 'Password baru wajib mengandung minimal 1 karakter simbol (mis. #, @, !, ?).';
    }
    return null;
}

// Cek Autentikasi Login & Session Timeout (30 Menit)
function require_login(): void {
    $timeout = 1800; // 30 menit
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        session_unset();
        session_destroy();
        header("Location: login.php?pesan=timeout");
        exit;
    }
    $_SESSION['last_activity'] = time();

    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        header("Location: login.php");
        exit;
    }
}

// Cek Otorisasi Role
function require_role(array $allowed_roles): void {
    require_login();
    if (!in_array($_SESSION['role'], $allowed_roles, true)) {
        http_response_code(403);
        die("<h3>403 Forbidden - Akses Ditolak</h3><p>Anda tidak memiliki izin untuk melakukan aksi ini.</p><a href='index.php'>Kembali ke Dashboard</a>");
    }
}