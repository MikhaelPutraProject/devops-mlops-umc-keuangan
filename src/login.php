<?php
// src/login.php
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/audit.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            $error = 'Format username tidak valid.';
        } else {
            $stmt = $pdo->prepare("SELECT id, username, nama_lengkap, password_hash, role, failed_attempts, locked_until FROM users WHERE username = :username LIMIT 1");
            $stmt->execute(['username' => $username]);
            $user = $stmt->fetch();

            if ($user) {
                if ($user['locked_until'] !== null && strtotime($user['locked_until']) > time()) {
                    $sisa_menit = ceil((strtotime($user['locked_until']) - time()) / 60);
                    $error = "Akun dikunci sementara karena 5x gagal login. Coba lagi dalam {$sisa_menit} menit.";
                } elseif (password_verify($password, $user['password_hash'])) {
                    $resetStmt = $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id");
                    $resetStmt->execute(['id' => $user['id']]);

                    session_regenerate_id(true);
                    unset($_SESSION['csrf_token']);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['last_activity'] = time();

                    log_audit(
                        $pdo,
                        (int)$user['id'],
                        $user['username'],
                        $user['role'],
                        'LOGIN',
                        'auth',
                        (int)$user['id'],
                        'Login berhasil ke UMC Finance Hub'
                    );

                    header("Location: index.php");
                    exit;
                } else {
                    $attempts = (int)$user['failed_attempts'] + 1;
                    $locked_until = ($attempts >= 5) ? date('Y-m-d H:i:s', time() + (15 * 60)) : null;

                    $failStmt = $pdo->prepare("UPDATE users SET failed_attempts = :attempts, locked_until = :locked WHERE id = :id");
                    $failStmt->execute([
                        'attempts' => $attempts,
                        'locked'   => $locked_until,
                        'id'       => $user['id']
                    ]);

                    if ($attempts >= 5) {
                        log_audit(
                            $pdo,
                            (int)$user['id'],
                            $user['username'],
                            $user['role'],
                            'LOGIN_LOCKED',
                            'auth',
                            (int)$user['id'],
                            'Akun dikunci 15 menit setelah 5x percobaan login gagal'
                        );
                    }

                    $error = ($attempts >= 5)
                        ? 'Percobaan gagal mencapai batas maksimal (5x). Akun dikunci 15 menit.'
                        : 'Username atau password yang Anda masukkan salah.';
                }
            } else {
                $error = 'Username atau password yang Anda masukkan salah.';
            }
        }
    }
}

$csrf_token = generate_csrf_token();
$is_timeout = isset($_GET['pesan']) && $_GET['pesan'] === 'timeout';
$is_locked_error = ($error !== '' && str_contains(strtolower($error), 'dikunci'));
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — UMC Finance Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/login.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center p-3">
    <main class="login-shell" aria-label="Formulir Login UMC Finance Hub">
        <div class="glass-card p-4 p-sm-5">
            <div class="text-center mb-4">
                <div class="brand-pill mb-3">
                    <i class="bi bi-shield-lock-fill" aria-hidden="true"></i> SECURE WORKSPACE
                </div>
                <h1 class="h2 login-title mb-1">
                    UMC <span class="text-gradient">Finance.</span>
                </h1>
                <p class="text-secondary small mb-0">Unisbank Media Center Cashflow Portal</p>
            </div>

            <?php if ($is_timeout): ?>
                <div class="alert alert-warning border-0 rounded-4 py-2 px-3 small mb-3 d-flex align-items-center gap-2" role="alert" aria-live="polite" id="loginTimeoutAlert">
                    <i class="bi bi-clock-history fs-5 flex-shrink-0" aria-hidden="true"></i>
                    <div>Sesi Anda berakhir setelah 30 menit tidak aktif. Silakan login kembali.</div>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger border-0 rounded-4 py-2 px-3 small mb-3 d-flex align-items-center gap-2" role="alert" aria-live="assertive" id="loginErrorAlert">
                    <i class="bi <?= $is_locked_error ? 'bi-shield-exclamation' : 'bi-exclamation-triangle-fill' ?> fs-5 flex-shrink-0" aria-hidden="true"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?= e($csrf_token) ?>">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary" for="usernameInput">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-secondary input-addon-left" aria-hidden="true">
                            <i class="bi bi-person-badge"></i>
                        </span>
                        <input type="text" id="usernameInput" name="username" class="form-control input-addon-right" autocomplete="username" autofocus required placeholder="bendahara / ketua">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label small fw-semibold text-secondary" for="passwordInput">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-secondary input-addon-left" aria-hidden="true">
                            <i class="bi bi-key"></i>
                        </span>
                        <input type="password" name="password" id="passwordInput" class="form-control border-end-0" autocomplete="current-password" required placeholder="••••••••">
                        <button class="btn btn-outline-secondary border-start-0 border-secondary border-opacity-25 text-secondary input-addon-right" type="button" id="togglePassword" aria-label="Tampilkan atau sembunyikan password" aria-pressed="false">
                            <i class="bi bi-eye" id="eyeIcon" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" id="btnLoginSubmit" class="btn btn-neon w-100">
                    Masuk ke Dashboard <i class="bi bi-arrow-right-short fs-5 align-middle" aria-hidden="true"></i>
                </button>
            </form>

            <div class="login-security-note text-center pt-3 mt-4">
                <i class="bi bi-lock-fill text-info me-1" aria-hidden="true"></i>
                Dilindungi proteksi brute-force (5x percobaan) &amp; sesi otomatis 30 menit.
            </div>
        </div>
    </main>

    <script src="assets/js/login.js"></script>
</body>
</html>