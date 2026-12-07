<?php
date_default_timezone_set('Asia/Jakarta');

function ensureAuditLogTable(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }

    try {
        $cek = $pdo->query("SHOW TABLES LIKE 'tb_riwayat_aktivitas'")->fetchColumn();
        if ($cek === false) {
            $pdo->exec("
                CREATE TABLE tb_riwayat_aktivitas (
                  id_log INT AUTO_INCREMENT PRIMARY KEY,
                  nama_admin VARCHAR(100) NOT NULL,
                  jenis_aksi VARCHAR(50) NOT NULL,
                  judul VARCHAR(150) NOT NULL,
                  deskripsi TEXT NOT NULL,
                  nip_pegawai VARCHAR(30) NULL,
                  nama_pegawai VARCHAR(150) NULL,
                  detail_data LONGTEXT NULL,
                  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  INDEX idx_created_at (created_at),
                  INDEX idx_nip_pegawai (nip_pegawai)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
        $checked = true;
    } catch (Throwable $e) {
        error_log('Gagal menyiapkan tabel tb_riwayat_aktivitas: ' . $e->getMessage());
    }
}

function catatAktivitas(
    PDO $pdo,
    string $jenis_aksi,
    string $judul,
    string $deskripsi,
    ?string $nip_pegawai = null,
    ?string $nama_pegawai = null,
    array $detail_data = []
): void {
    try {
        ensureAuditLogTable($pdo);

        $nama_admin = trim((string) ($_SESSION['nama'] ?? 'Admin'));
        if ($nama_admin === '') {
            $nama_admin = 'Admin';
        }

        $json_detail = !empty($detail_data)
            ? json_encode($detail_data, JSON_UNESCAPED_UNICODE)
            : null;

        $stmt = $pdo->prepare("
            INSERT INTO tb_riwayat_aktivitas
                (nama_admin, jenis_aksi, judul, deskripsi, nip_pegawai, nama_pegawai, detail_data, created_at)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $nama_admin,
            $jenis_aksi,
            $judul,
            $deskripsi,
            $nip_pegawai,
            $nama_pegawai,
            $json_detail,
            date('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        error_log('Gagal mencatat audit log: ' . $e->getMessage());
    }
}