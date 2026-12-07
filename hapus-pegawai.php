<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/audit-log.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: data-pegawai.php');
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? '';
$target_val = trim($_POST['target_id'] ?? '');

if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    $_SESSION['pegawai_delete_flash'] = [
        'type'    => 'error',
        'message' => 'Sesi keamanan kedaluwarsa. Silakan muat ulang halaman dan coba lagi.',
    ];
    session_write_close();
    header('Location: data-pegawai.php');
    exit;
}

if ($target_val === '') {
    $_SESSION['pegawai_delete_flash'] = [
        'type'    => 'error',
        'message' => 'ID/NIP pegawai tidak terkirim.',
    ];
    session_write_close();
    header('Location: data-pegawai.php');
    exit;
}

try {
    // Deteksi kolom kunci utama di tb_pegawai (id_pegawai / id / nip)
    $cols = $pdo->query("SHOW COLUMNS FROM tb_pegawai")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('id_pegawai', $cols, true)) {
        $pkCol = 'id_pegawai';
    } elseif (in_array('id', $cols, true)) {
        $pkCol = 'id';
    } else {
        $pkCol = 'nip';
    }

    $pdo->beginTransaction();

    $stmtCek = $pdo->prepare("SELECT nama, nip FROM tb_pegawai WHERE `$pkCol` = ? LIMIT 1");
    $stmtCek->execute([$target_val]);
    $pegawai = $stmtCek->fetch();

    if (!$pegawai) {
        $pdo->rollBack();
        $_SESSION['pegawai_delete_flash'] = [
            'type'    => 'error',
            'message' => 'Data pegawai tidak ditemukan di database.',
        ];
        session_write_close();
        header('Location: data-pegawai.php');
        exit;
    }

    // Hard delete permanen
    $stmtDelete = $pdo->prepare("DELETE FROM tb_pegawai WHERE `$pkCol` = ?");
    $stmtDelete->execute([$target_val]);

    if ($stmtDelete->rowCount() === 0) {
        $pdo->rollBack();
        $_SESSION['pegawai_delete_flash'] = [
            'type'    => 'error',
            'message' => 'Data gagal dihapus dari database (0 baris terhapus).',
        ];
        session_write_close();
        header('Location: data-pegawai.php');
        exit;
    }

    $pdo->commit();

    catatAktivitas(
        $pdo,
        'Hapus Permanen',
        'Menghapus Data Pegawai Secara Permanen',
        'Data pegawai dihapus permanen dari database',
        $pegawai['nip'] ?? null,
        $pegawai['nama'] ?? null,
        [
            'Status Penghapusan' => 'Permanen',
        ]
    );

    $_SESSION['pegawai_delete_flash'] = [
        'type'    => 'success',
        'message' => 'Data pegawai telah dihapus secara permanen dari sistem.',
        'nama'    => $pegawai['nama'] ?? '',
        'nip'     => $pegawai['nip'] ?? '',
    ];
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Gagal hard delete pegawai: ' . $e->getMessage());

    $msg = ((string) $e->getCode() === '23000')
        ? 'Data tidak dapat dihapus karena masih terhubung dengan tabel lain di database.'
        : 'Gagal menghapus data: ' . $e->getMessage();

    $_SESSION['pegawai_delete_flash'] = [
        'type'    => 'error',
        'message' => $msg,
    ];
}

session_write_close();
header('Location: data-pegawai.php');
exit;