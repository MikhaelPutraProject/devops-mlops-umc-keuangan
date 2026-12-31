<?php
// src/includes/audit.php
// Modul pencatatan & pembacaan Audit Log Aktivitas (append-only, tahan gagal bila tabel belum dimigrasi)

/**
 * Ambil alamat IP klien secara aman (mendukung reverse proxy / Cloudflare).
 */
function get_client_ip(): string {
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '',
    ];

    foreach ($candidates as $raw) {
        if ($raw === '') {
            continue;
        }
        $first = trim(explode(',', $raw)[0]);
        if (filter_var($first, FILTER_VALIDATE_IP) !== false) {
            return substr($first, 0, 45);
        }
    }

    return 'unknown';
}

/**
 * Mapping kategori aksi audit ke label ramah pengguna, kategori filter, dan warna badge Bootstrap.
 *
 * @return array{label: string, badge: string, group: string}
 */
function format_audit_badge(string $aksi): array {
    $map = [
        'LOGIN'           => ['label' => 'Login',          'badge' => 'bg-info bg-opacity-25 text-info',       'group' => 'auth'],
        'LOGOUT'          => ['label' => 'Logout',         'badge' => 'bg-secondary bg-opacity-25 text-light', 'group' => 'auth'],
        'LOGIN_LOCKED'    => ['label' => 'Akun Dikunci',   'badge' => 'bg-danger bg-opacity-25 text-danger',   'group' => 'auth'],
        'GANTI_PASSWORD'  => ['label' => 'Ganti Password', 'badge' => 'bg-warning bg-opacity-25 text-warning', 'group' => 'auth'],
        'TAMBAH_KAS'      => ['label' => 'Tambah Kas',     'badge' => 'bg-success bg-opacity-25 text-success', 'group' => 'kas'],
        'EDIT_KAS'        => ['label' => 'Edit Kas',       'badge' => 'bg-warning bg-opacity-25 text-warning', 'group' => 'kas'],
        'HAPUS_KAS'       => ['label' => 'Hapus Kas',      'badge' => 'bg-danger bg-opacity-25 text-danger',   'group' => 'kas'],
        'TAMBAH_TRANSAKSI'=> ['label' => 'Tambah Arus',    'badge' => 'bg-success bg-opacity-25 text-success', 'group' => 'transaksi'],
        'EDIT_TRANSAKSI'  => ['label' => 'Edit Arus',      'badge' => 'bg-warning bg-opacity-25 text-warning', 'group' => 'transaksi'],
        'HAPUS_TRANSAKSI' => ['label' => 'Hapus Arus',     'badge' => 'bg-danger bg-opacity-25 text-danger',   'group' => 'transaksi'],
        'TAMBAH_ANGGOTA'  => ['label' => 'Tambah Anggota', 'badge' => 'bg-success bg-opacity-25 text-success', 'group' => 'anggota'],
        'EDIT_ANGGOTA'    => ['label' => 'Edit Anggota',   'badge' => 'bg-warning bg-opacity-25 text-warning', 'group' => 'anggota'],
        'HAPUS_ANGGOTA'   => ['label' => 'Hapus Anggota',  'badge' => 'bg-danger bg-opacity-25 text-danger',   'group' => 'anggota'],
        'TAMBAH_ANGGARAN' => ['label' => 'Tambah Anggaran','badge' => 'bg-success bg-opacity-25 text-success', 'group' => 'anggaran'],
        'EDIT_ANGGARAN'   => ['label' => 'Edit Anggaran',  'badge' => 'bg-warning bg-opacity-25 text-warning', 'group' => 'anggaran'],
        'HAPUS_ANGGARAN'  => ['label' => 'Hapus Anggaran', 'badge' => 'bg-danger bg-opacity-25 text-danger',   'group' => 'anggaran'],
        'EXPORT_CSV'      => ['label' => 'Export Excel',   'badge' => 'bg-primary bg-opacity-25 text-info',    'group' => 'export'],
        'CETAK_LAPORAN'   => ['label' => 'Cetak PDF',      'badge' => 'bg-primary bg-opacity-25 text-info',    'group' => 'export'],
        'BACKUP_SQL'      => ['label' => 'Backup DB',      'badge' => 'bg-primary bg-opacity-25 text-info',    'group' => 'export'],
    ];

    return $map[$aksi] ?? [
        'label' => $aksi,
        'badge' => 'bg-secondary bg-opacity-25 text-light',
        'group' => 'other',
    ];
}

/**
 * Catat aktivitas ke tabel audit_logs secara aman (tidak memutus alur utama bila tabel belum tersedia).
 */
function log_audit(
    PDO $pdo,
    ?int $user_id,
    string $username,
    string $role,
    string $aksi,
    string $entitas,
    ?int $entitas_id,
    string $detail
): bool {
    $trimmed_detail = trim($detail);
    $safe_detail = function_exists('mb_substr')
        ? mb_substr($trimmed_detail, 0, 250, 'UTF-8')
        : substr($trimmed_detail, 0, 250);
    $safe_username = substr(trim($username), 0, 50);
    $safe_role = substr(trim($role), 0, 20);
    $safe_aksi = substr(trim($aksi), 0, 50);
    $safe_entitas = substr(trim($entitas), 0, 50);

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO audit_logs (user_id, username, role, aksi, entitas, entitas_id, detail, ip_address)
             VALUES (:uid, :uname, :role, :aksi, :entitas, :eid, :detail, :ip)"
        );
        return $stmt->execute([
            'uid'     => $user_id,
            'uname'   => $safe_username,
            'role'    => $safe_role,
            'aksi'    => $safe_aksi,
            'entitas' => $safe_entitas,
            'eid'     => $entitas_id,
            'detail'  => $safe_detail,
            'ip'      => get_client_ip(),
        ]);
    } catch (PDOException $e) {
        error_log("Audit Log Write Error: " . $e->getMessage());
        return false;
    }
}

/**
 * Ambil daftar riwayat audit terbaru (read-only).
 */
function get_audit_logs(PDO $pdo, int $limit = 100): array {
    $safe_limit = max(1, min(200, $limit));
    try {
        $stmt = $pdo->prepare(
            "SELECT id, user_id, username, role, aksi, entitas, entitas_id, detail, ip_address, created_at
             FROM audit_logs
             ORDER BY created_at DESC, id DESC
             LIMIT :lim"
        );
        $stmt->bindValue(':lim', $safe_limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Audit Log Read Error: " . $e->getMessage());
        return [];
    }
}
