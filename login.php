<?php
session_start();
require_once __DIR__ . '/koneksi.php';

// 1. Jika session masih aktif, langsung arahkan ke dashboard
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header('Location: dashbord.php');
    exit;
}

// 2. Cek cookie "Ingatkan perangkat ini" untuk masuk otomatis
if (!empty($_COOKIE['remember_dishub'])) {
    $parts = explode(':', $_COOKIE['remember_dishub'], 2);
    if (count($parts) === 2) {
        [$id_admin, $token] = $parts;
        try {
            $stmt = $pdo->prepare("SELECT id_admin, username, nama, role, remember_token FROM tb_admin WHERE id_admin = :id LIMIT 1");
            $stmt->execute([':id' => $id_admin]);
            $admin = $stmt->fetch();

            if ($admin && !empty($admin['remember_token']) && hash_equals($admin['remember_token'], hash('sha256', $token))) {
                session_regenerate_id(true);
                $_SESSION['login']    = true;
                $_SESSION['id_admin'] = $admin['id_admin'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['nama']     = $admin['nama'];
                $_SESSION['role']     = $admin['role'];

                header('Location: dashbord.php');
                exit;
            }
        } catch (PDOException $e) {
            error_log('Auto-login error: ' . $e->getMessage());
        }
    }
    setcookie('remember_dishub', '', time() - 3600, '/');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Pegawai - Dinas Perhubungan Kota Bogor</title>
    <!-- Google Font: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome Icon untuk Toggle Password -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- File CSS Eksternal -->
    <link rel="stylesheet" href="assets/css/login.css">
    <!-- Library SweetAlert2 untuk Pop-Up -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <!-- Sisi Kiri: Branding & Logo -->
    <div class="left-section">
        <div class="logo-container">
            <img src="assets/img/logo-kota-bgr.png" alt="Logo Kota Bogor" onerror="this.src='https://via.placeholder.com/90x100?text=Kota+Bogor'">
            <img src="assets/img/banner-dishub.png" alt="Logo Perhubungan" onerror="this.src='https://via.placeholder.com/90x100?text=Dishub'">
        </div>
        <h2>Sistem Manajemen Pegawai</h2>
        <p>Dinas Perhubungan Kota Bogor</p>
    </div>

    <!-- Sisi Kanan: Form Login -->
    <div class="right-section">
        <div class="login-wrapper">
            <h1 class="title-welcome">Selamat Datang</h1>
            <h3 class="subtitle-welcome">Di Sistem Manajemen Pegawai</h3>

            <form action="periksa.php" method="POST">
                <div class="form-group">
                    <input type="text" name="username" class="input-control" placeholder="Username" required autocomplete="username">
                </div>

                <div class="form-group">
                    <input type="password" id="passwordInput" name="password" class="input-control" placeholder="Kata Sandi" required autocomplete="current-password">
                    <i class="fa-regular fa-eye-slash toggle-password" id="togglePassword"></i>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">masuk</button>

                    <label class="remember-label">
                        <input type="checkbox" name="remember" value="1">
                        <span>Ingatkan perangkat ini</span>
                    </label>
                </div>
            </form>
        </div>

        <div class="footer-text">
            <p>Laman Khusus Administrator</p>
            <p>&copy; Dinas Perhubungan Kota Bogor</p>
        </div>
    </div>
    <script src="assets/js/login.js"></script>

</body>
</html>