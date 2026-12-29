<?php
// src/logout.php
require_once __DIR__ . '/config/security.php';

if (!empty($_SESSION['user_id']) && !empty($_SESSION['username']) && !empty($_SESSION['role'])) {
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/includes/audit.php';
    log_audit(
        $pdo,
        (int)$_SESSION['user_id'],
        (string)$_SESSION['username'],
        (string)$_SESSION['role'],
        'LOGOUT',
        'auth',
        (int)$_SESSION['user_id'],
        'Keluar dari sistem secara normal'
    );
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

header("Location: login.php");
exit;
