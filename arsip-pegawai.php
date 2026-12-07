<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flash_type    = '';
$flash_title   = '';
$flash_message = '';
$flash_nama    = '';
$flash_nip     = '';

if (isset($_SESSION['pegawai_arsip_flash'])) {
    $flash_type    = $_SESSION['pegawai_arsip_flash']['type'] ?? '';
    $flash_title   = $_SESSION['pegawai_arsip_flash']['title'] ?? '';
    $flash_message = $_SESSION['pegawai_arsip_flash']['message'] ?? '';
    $flash_nama    = $_SESSION['pegawai_arsip_flash']['nama'] ?? '';
    $flash_nip     = $_SESSION['pegawai_arsip_flash']['nip'] ?? '';
    unset($_SESSION['pegawai_arsip_flash']);
} elseif (isset($_SESSION['pegawai_delete_flash'])) {
    $flash_type    = $_SESSION['pegawai_delete_flash']['type'] ?? '';
    $flash_title   = ($flash_type === 'success') ? 'Data Berhasil Dihapus' : 'Gagal Menghapus Data';
    $flash_message = $_SESSION['pegawai_delete_flash']['message'] ?? '';
    $flash_nama    = $_SESSION['pegawai_delete_flash']['nama'] ?? '';
    $flash_nip     = $_SESSION['pegawai_delete_flash']['nip'] ?? '';
    unset($_SESSION['pegawai_delete_flash']);
}

$arsip_list = [];
$pk_col = 'nip';

try {
    $cols = $pdo->query("SHOW COLUMNS FROM tb_pegawai")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('id_pegawai', $cols, true)) {
        $pk_col = 'id_pegawai';
    } elseif (in_array('id', $cols, true)) {
        $pk_col = 'id';
    }

    $pkSelect     = ($pk_col !== 'nip') ? "p.`$pk_col` AS row_pk," : "p.nip AS row_pk,";
    $statusSelect = in_array('status_kepegawaian', $cols, true) ? "p.status_kepegawaian," : "'PNS' AS status_kepegawaian,";
    $masukSelect  = in_array('tanggal_masuk', $cols, true) ? "p.tanggal_masuk," : "NULL AS tanggal_masuk,";
    $alasanSelect = in_array('alasan_arsip', $cols, true) ? "p.alasan_arsip," : "'Diarsipkan' AS alasan_arsip,";
    $tglArsipSel  = in_array('tanggal_arsip', $cols, true) ? "p.tanggal_arsip," : "NULL AS tanggal_arsip,";
    $whereArsip   = in_array('is_arsip', $cols, true) ? "WHERE COALESCE(p.is_arsip, 0) = 1" : "WHERE 1 = 0";

    $sql = "SELECT 
                $pkSelect
                p.nip,
                p.nik,
                p.nama,
                p.jenis_kelamin,
                p.no_telepon,
                $statusSelect
                $masukSelect
                $alasanSelect
                $tglArsipSel
                u.nama_subag_seksi_uptd AS unit_kerja,
                j.nama_jabatan,
                pg.nama_pangkat,
                pg.golongan
            FROM tb_pegawai p
            LEFT JOIN tb_unit_kerja u ON p.id_unit = u.id_unit
            LEFT JOIN tb_jabatan j ON p.id_jabatan = j.id_jabatan
            LEFT JOIN tb_pangkat pg ON p.id_pangkat = pg.id_pangkat
            $whereArsip
            ORDER BY p.tanggal_arsip DESC, p.nama ASC";

    $stmt = $pdo->query($sql);
    $arsip_list = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal mengambil data arsip pegawai: ' . $e->getMessage());
    $arsip_list = [];
}

$total_arsip = count($arsip_list);

function formatTanggalIndoArsip(?string $tgl): string
{
    if (empty($tgl) || $tgl === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($tgl);
    if ($ts === false) {
        return '-';
    }
    $bln = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    return (int) date('j', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>DISHUB Kota Bogor - Arsip Pegawai</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="assets/css/data-pegawai.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="assets/css/arsip-pegawai.css?v=<?= time() ?>" />
  <link rel="icon" type="image/png" href="assets/img/banner-dishub.png" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
  <script src="assets/js/arsip-pegawai.js?v=<?= time() ?>" defer></script>
</head>
<body
  data-flash-type="<?= htmlspecialchars($flash_type) ?>"
  data-flash-title="<?= htmlspecialchars($flash_title) ?>"
  data-flash-message="<?= htmlspecialchars($flash_message) ?>"
  data-flash-nama="<?= htmlspecialchars($flash_nama) ?>"
  data-flash-nip="<?= htmlspecialchars($flash_nip) ?>"
>
  <?php include 'header.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <div class="arsip-title-group">
        <h2 class="page-title">Arsip Pegawai</h2>
        <span class="badge-arsip-count"><?= $total_arsip ?> Data Diarsipkan</span>
      </div>

      <div class="arsip-header-actions">
        <a href="data-pegawai.php" class="btn-back-aktif">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
          </svg>
          <span>Kembali ke Pegawai Aktif</span>
        </a>
      </div>
    </div>

    <div class="table-container">
      <table class="pegawai-table" id="arsipTable">
        <thead>
          <tr>
            <th class="col-no">No</th>
            <th class="col-nip">NIP</th>
            <th class="col-nik">NIK</th>
            <th class="col-nama">Nama Lengkap</th>
            <th class="col-jk">Jenis Kelamin</th>
            <th class="col-telp">No. Telepon</th>
            <th class="col-unit">Unit Kerja Terakhir</th>
            <th class="col-jabatan">Jabatan Terakhir</th>
            <th class="col-pangkat">Pangkat / Golongan</th>
            <th class="col-status">Status</th>
            <th class="col-tgl-masuk">Tgl. Masuk</th>
            <th class="col-pensiun">Keterangan Arsip</th>
            <th class="col-aksi">Aksi</th>
          </tr>
        </thead>
        <tbody id="arsipTableBody">
          <?php if ($total_arsip > 0): ?>
            <?php $no = 1; foreach ($arsip_list as $row): ?>
              <?php
                if (!empty($row['nama_pangkat']) && !empty($row['golongan'])) {
                    $pangkat_text = $row['nama_pangkat'] . ' (' . $row['golongan'] . ')';
                } elseif (!empty($row['nama_pangkat'])) {
                    $pangkat_text = $row['nama_pangkat'];
                } else {
                    $pangkat_text = '-';
                }

                $jk_code = strtoupper(trim($row['jenis_kelamin'] ?? ''));
                $jk_text = ($jk_code === 'L') ? 'Laki-laki' : (($jk_code === 'P') ? 'Perempuan' : '-');

                $statusKepeg = trim((string) ($row['status_kepegawaian'] ?? 'PNS'));
                if ($statusKepeg === '') {
                    $statusKepeg = 'PNS';
                }

                $tglMasukStr = formatTanggalIndoArsip($row['tanggal_masuk'] ?? null);
                $tglArsipStr = formatTanggalIndoArsip($row['tanggal_arsip'] ?? null);
                $alasanStr   = trim((string) ($row['alasan_arsip'] ?? 'Diarsipkan'));
              ?>
              <tr class="data-row">
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nip'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['nik'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['nama'] ?? '-') ?></td>
                <td><?= htmlspecialchars($jk_text) ?></td>
                <td><?= htmlspecialchars($row['no_telepon'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['unit_kerja'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['nama_jabatan'] ?? '-') ?></td>
                <td><?= htmlspecialchars($pangkat_text) ?></td>
                <td><span class="badge-status is-pns"><?= htmlspecialchars($statusKepeg) ?></span></td>
                <td><?= htmlspecialchars($tglMasukStr) ?></td>
                <td class="cell-pensiun">
                  <span class="badge-alasan-arsip"><?= htmlspecialchars($alasanStr) ?></span><br />
                  <small>Diarsipkan: <?= htmlspecialchars($tglArsipStr) ?></small>
                </td>
                <td>
                  <button
                    type="button"
                    class="btn-restore-row"
                    data-target="<?= htmlspecialchars((string) ($row['row_pk'] ?? '')) ?>"
                    data-nip="<?= htmlspecialchars($row['nip'] ?? '') ?>"
                    data-nama="<?= htmlspecialchars($row['nama'] ?? 'Pegawai') ?>"
                  >
                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="1 4 1 10 7 10"></polyline>
                      <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                    </svg>
                    <span>Pulihkan</span>
                  </button>
                  <button
                    type="button"
                    class="btn-delete-row"
                    data-target="<?= htmlspecialchars((string) ($row['row_pk'] ?? '')) ?>"
                    data-nip="<?= htmlspecialchars($row['nip'] ?? '') ?>"
                    data-nama="<?= htmlspecialchars($row['nama'] ?? 'Pegawai') ?>"
                  >
                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="3 6 5 6 21 6"></polyline>
                      <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                    </svg>
                    <span>Hapus</span>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="13" class="arsip-empty-cell">
                Belum ada data pegawai yang diarsipkan.
              </td>
            </tr>
          <?php endif; ?>

          <?php for ($i = max(1, $total_arsip); $i < 12; $i++): ?>
            <tr class="empty-row">
              <?= str_repeat('<td></td>', 13) ?>
            </tr>
          <?php endfor; ?>
        </tbody>
      </table>
    </div>
  </main>

  <form id="formPulihkanPegawai" method="POST" action="proses-arsip.php" class="hidden-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="aksi" value="pulihkan">
    <input type="hidden" name="target_id" id="restoreTargetInput" value="">
  </form>

  <form id="formHardDelete" method="POST" action="hapus-pegawai.php" class="hidden-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="target_id" id="deleteTargetInput" value="">
  </form>
</body>
</html>