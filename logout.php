<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/audit-log.php';

$nama_admin_logout = $_SESSION['nama'] ?? 'Admin';
$username_logout = $_SESSION['username'] ?? '-';

if (!empty($_SESSION['login']) && $_SESSION['login'] === true) {
    catatAktivitas(
        $pdo,
        'Logout',
        'Admin Keluar dari Sistem',
        'Admin keluar dari sistem',
        null,
        null,
        [
            'Admin' => $nama_admin_logout,
            'Username' => $username_logout,
        ]
    );
}

// 1. Hapus remember_token di database jika ada
if (!empty($_SESSION['id_admin'])) {
    try {
        $stmt = $pdo->prepare("UPDATE tb_admin SET remember_token = NULL WHERE id_admin = :id");
        $stmt->execute([':id' => $_SESSION['id_admin']]);
    } catch (PDOException $e) {
        error_log('Gagal hapus remember_token: ' . $e->getMessage());
    }
}

// 2. Kosongkan seluruh data session
$_SESSION = [];

// 3. Hapus cookie session PHPSESSID di browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 4. Hapus cookie auto-login remember_dishub di browser
setcookie('remember_dishub', '', time() - 3600, '/');

// 5. Hancurkan session di server
session_destroy();

// 6. Header anti-cache
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Keluar...</title>
  <script>
    // Timpa riwayat halaman agar tombol Back tidak kembali ke halaman sebelumnya
    window.location.replace('login.php');
  </script>
</head>
<body></body>
</html>