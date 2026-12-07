<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/audit-log.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: data-pegawai.php');
    exit;
}

$csrf = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    $_SESSION['pegawai_arsip_flash'] = [
        'type'    => 'error',
        'message' => 'Token keamanan tidak valid. Silakan muat ulang halaman.',
    ];
    header('Location: data-pegawai.php');
    exit;
}

$aksi     = trim($_POST['aksi'] ?? '');
$targetId = trim($_POST['target_id'] ?? '');
$alasan   = trim($_POST['alasan_arsip'] ?? 'Pensiun');
$redirect = ($aksi === 'pulihkan') ? 'arsip-pegawai.php' : 'data-pegawai.php';

if ($targetId === '' || !in_array($aksi, ['arsipkan', 'pulihkan'], true)) {
    $_SESSION['pegawai_arsip_flash'] = [
        'type'    => 'error',
        'message' => 'Data pegawai atau aksi tidak valid.',
    ];
    header("Location: $redirect");
    exit;
}

try {
    $cols = $pdo->query("SHOW COLUMNS FROM tb_pegawai")->fetchAll(PDO::FETCH_COLUMN);
    $pkCol = 'nip';
    if (in_array('id_pegawai', $cols, true)) {
        $pkCol = 'id_pegawai';
    } elseif (in_array('id', $cols, true)) {
        $pkCol = 'id';
    }

    $stmtFind = $pdo->prepare("SELECT nip, nama, alasan_arsip, tanggal_arsip FROM tb_pegawai WHERE `$pkCol` = :id LIMIT 1");
    $stmtFind->execute([':id' => $targetId]);
    $pegawai = $stmtFind->fetch();

    if (!$pegawai) {
        $_SESSION['pegawai_arsip_flash'] = [
            'type'    => 'error',
            'message' => 'Data pegawai tidak ditemukan di database.',
        ];
        header("Location: $redirect");
        exit;
    }

    if ($aksi === 'arsipkan') {
        $alasanFinal = $alasan !== '' ? $alasan : 'Diarsipkan';
        $stmt = $pdo->prepare("
            UPDATE tb_pegawai
            SET is_arsip = 1,
                alasan_arsip = :alasan,
                tanggal_arsip = CURDATE()
            WHERE `$pkCol` = :id
        ");
        $stmt->execute([
            ':alasan' => $alasanFinal,
            ':id'     => $targetId,
        ]);

        $_SESSION['pegawai_arsip_flash'] = [
            'type'    => 'success',
            'title'   => 'Pegawai Berhasil Diarsipkan',
            'message' => 'Data dipindahkan ke halaman Arsip Pegawai (' . $alasanFinal . ').',
            'nama'    => $pegawai['nama'] ?? '-',
            'nip'     => $pegawai['nip'] ?? '-',
        ];

        catatAktivitas(
            $pdo,
            'Arsipkan Data',
            'Mengarsipkan Data Pegawai',
            'Data pegawai diarsipkan dengan keterangan: ' . $alasanFinal,
            $pegawai['nip'] ?? null,
            $pegawai['nama'] ?? null,
            [
                'Status Arsip' => 'Diarsipkan',
                'Keterangan Arsip' => $alasanFinal,
                'Tanggal Arsip' => date('Y-m-d'),
            ]
        );
    } else {
        $stmt = $pdo->prepare("
            UPDATE tb_pegawai
            SET is_arsip = 0,
                alasan_arsip = NULL,
                tanggal_arsip = NULL
            WHERE `$pkCol` = :id
        ");
        $stmt->execute([':id' => $targetId]);

        $_SESSION['pegawai_arsip_flash'] = [
            'type'    => 'success',
            'title'   => 'Pegawai Berhasil Dipulihkan',
            'message' => 'Data pegawai dikembalikan ke daftar pegawai aktif.',
            'nama'    => $pegawai['nama'] ?? '-',
            'nip'     => $pegawai['nip'] ?? '-',
        ];

        catatAktivitas(
            $pdo,
            'Pulihkan Data',
            'Memulihkan Data Pegawai',
            'Data pegawai dipulihkan dari arsip menjadi pegawai aktif',
            $pegawai['nip'] ?? null,
            $pegawai['nama'] ?? null,
            [
                'Status Arsip' => 'Dipulihkan',
                'Keterangan Sebelumnya' => $pegawai['alasan_arsip'] ?? '-',
                'Tanggal Arsip Sebelumnya' => $pegawai['tanggal_arsip'] ?? '-',
            ]
        );
    }
} catch (PDOException $e) {
    error_log('Gagal memproses arsip pegawai: ' . $e->getMessage());
    $_SESSION['pegawai_arsip_flash'] = [
        'type'    => 'error',
        'message' => 'Terjadi kesalahan database saat memproses arsip.',
    ];
}

header("Location: $redirect");
exit;