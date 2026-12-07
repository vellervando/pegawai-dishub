<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/audit-log.php';

// 1. Pastikan request dikirim melalui method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// 2. Ambil input
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$remember = !empty($_POST['remember']);

// 3. Validasi input tidak boleh kosong
if ($username === '' || $password === '') {
    header('Location: login.php?pesan=kosong');
    exit;
}

try {
    // 4. Cari akun Admin berdasarkan username
    $sql  = "SELECT id_admin, username, nama, password, role 
             FROM tb_admin 
             WHERE username = :username 
             LIMIT 1";
             
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':username' => $username]);
    $admin = $stmt->fetch();

} catch (PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    die('Terjadi kesalahan pada sistem.');
}

// 5. Cek apakah akun admin tidak ditemukan ATAU password salah
if (!$admin || !password_verify($password, $admin['password'])) {
    header('Location: login.php?pesan=gagal');
    exit;
}

// 6. Simpan session Admin
session_regenerate_id(true);
$_SESSION['login']    = true;
$_SESSION['id_admin'] = $admin['id_admin'];
$_SESSION['username'] = $admin['username'];
$_SESSION['nama']     = $admin['nama'];
$_SESSION['role']     = $admin['role'];

catatAktivitas(
    $pdo,
    'Login',
    'Admin Masuk ke Sistem',
    'Admin berhasil masuk ke sistem',
    null,
    null,
    [
        'Admin' => $admin['nama'],
        'Username' => $admin['username'],
    ]
);

// 7. Proses fitur "Ingatkan perangkat ini" (berlaku 30 hari)
try {
    if ($remember) {
        $raw_token    = bin2hex(random_bytes(32));
        $hashed_token = hash('sha256', $raw_token);

        $upd = $pdo->prepare("UPDATE tb_admin SET remember_token = :token WHERE id_admin = :id");
        $upd->execute([
            ':token' => $hashed_token,
            ':id'    => $admin['id_admin']
        ]);

        setcookie(
            'remember_dishub',
            $admin['id_admin'] . ':' . $raw_token,
            [
                'expires'  => time() + (86400 * 30),
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );
    } else {
        $upd = $pdo->prepare("UPDATE tb_admin SET remember_token = NULL WHERE id_admin = :id");
        $upd->execute([':id' => $admin['id_admin']]);
        setcookie('remember_dishub', '', time() - 3600, '/');
    }
} catch (PDOException $e) {
    error_log('Remember token error: ' . $e->getMessage());
}

header('Location: dashbord.php', true, 303);
exit;
?>