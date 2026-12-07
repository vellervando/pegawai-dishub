<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$flash_type          = '';
$flash_message       = '';
$flash_nama          = '';
$flash_nip           = '';
$edit_flash_type     = '';
$edit_flash_message  = '';
$edit_flash_nama     = '';
$edit_flash_nip      = '';
$arsip_flash_type    = '';
$arsip_flash_title   = '';
$arsip_flash_message = '';
$arsip_flash_nama    = '';
$arsip_flash_nip     = '';

if (isset($_SESSION['pegawai_delete_flash'])) {
    $flash_type    = $_SESSION['pegawai_delete_flash']['type'] ?? '';
    $flash_message = $_SESSION['pegawai_delete_flash']['message'] ?? '';
    $flash_nama    = $_SESSION['pegawai_delete_flash']['nama'] ?? '';
    $flash_nip     = $_SESSION['pegawai_delete_flash']['nip'] ?? '';
    unset($_SESSION['pegawai_delete_flash']);
}

if (isset($_SESSION['pegawai_edit_flash'])) {
    $edit_flash_type    = $_SESSION['pegawai_edit_flash']['type'] ?? '';
    $edit_flash_message = $_SESSION['pegawai_edit_flash']['message'] ?? '';
    $edit_flash_nama    = $_SESSION['pegawai_edit_flash']['nama'] ?? '';
    $edit_flash_nip     = $_SESSION['pegawai_edit_flash']['nip'] ?? '';
    unset($_SESSION['pegawai_edit_flash']);
}

if (isset($_SESSION['pegawai_arsip_flash'])) {
    $arsip_flash_type    = $_SESSION['pegawai_arsip_flash']['type'] ?? '';
    $arsip_flash_title   = $_SESSION['pegawai_arsip_flash']['title'] ?? '';
    $arsip_flash_message = $_SESSION['pegawai_arsip_flash']['message'] ?? '';
    $arsip_flash_nama    = $_SESSION['pegawai_arsip_flash']['nama'] ?? '';
    $arsip_flash_nip     = $_SESSION['pegawai_arsip_flash']['nip'] ?? '';
    unset($_SESSION['pegawai_arsip_flash']);
}

$pegawai_list = [];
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
    $shiftSelect  = in_array('shift', $cols, true) ? "p.shift," : "'Non-Shift' AS shift,";
    $masukSelect  = in_array('tanggal_masuk', $cols, true) ? "p.tanggal_masuk," : "NULL AS tanggal_masuk,";
    $keluarSelect = in_array('tanggal_keluar', $cols, true) ? "p.tanggal_keluar," : "NULL AS tanggal_keluar,";
    $whereActive  = in_array('is_arsip', $cols, true) ? "WHERE COALESCE(p.is_arsip, 0) = 0" : "";

    $sql = "SELECT 
                $pkSelect
                p.nip,
                p.nik,
                p.nama,
                p.tempat_lahir,
                p.tanggal_lahir,
                p.jenis_kelamin,
                p.alamat_rumah,
                p.email,
                p.no_telepon,
                $statusSelect
                $shiftSelect
                $masukSelect
                $keluarSelect
                u.nama_subag_seksi_uptd AS unit_kerja,
                j.nama_jabatan,
                j.kelas_jabatan,
                pg.nama_pangkat,
                pg.golongan
            FROM tb_pegawai p
            LEFT JOIN tb_unit_kerja u ON p.id_unit = u.id_unit
            LEFT JOIN tb_jabatan j ON p.id_jabatan = j.id_jabatan
            LEFT JOIN tb_pangkat pg ON p.id_pangkat = pg.id_pangkat
            $whereActive
            ORDER BY p.nama ASC";

    $stmt = $pdo->query($sql);
    $pegawai_list = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal mengambil data pegawai: ' . $e->getMessage());
    $pegawai_list = [];
}

$total_pegawai = count($pegawai_list);

function formatTanggalIndo(?string $tgl): string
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

function hitungInfoPensiun(?string $tglLahir): array
{
    if (empty($tglLahir) || $tglLahir === '0000-00-00') {
        return ['tanggal' => '-', 'keterangan' => '-', 'sudah_pensiun' => false];
    }
    try {
        $lahir   = new DateTime($tglLahir);
        $pensiun = (clone $lahir)->modify('+58 years');
        $today   = new DateTime('today');
        $tglStr  = formatTanggalIndo($pensiun->format('Y-m-d'));

        if ($pensiun <= $today) {
            return [
                'tanggal'       => 'Berakhir di ' . $tglStr,
                'keterangan'    => 'Sudah Umur 58 Thn • Tersisa 0 Tahun 0 Bulan 0 Hari',
                'sudah_pensiun' => true,
            ];
        }

        $sisa = $today->diff($pensiun);
        return [
            'tanggal'       => 'Berakhir di ' . $tglStr,
            'keterangan'    => 'Tersisa ' . $sisa->y . ' Tahun ' . $sisa->m . ' Bulan ' . $sisa->d . ' Hari lagi',
            'sudah_pensiun' => false,
        ];
    } catch (Throwable $e) {
        return ['tanggal' => '-', 'keterangan' => '-', 'sudah_pensiun' => false];
    }
}

function hitungTotalMasaKerja(?string $tglMasuk, ?string $tglKeluar): string
{
    if (empty($tglMasuk) || $tglMasuk === '0000-00-00') {
        return '-';
    }
    try {
        $masuk = new DateTime($tglMasuk);
        $akhir = (!empty($tglKeluar) && $tglKeluar !== '0000-00-00')
            ? new DateTime($tglKeluar)
            : new DateTime('today');

        if ($akhir < $masuk) {
            return '0 Tahun 0 Bulan 0 Hari';
        }

        $diff = $masuk->diff($akhir);
        return $diff->y . ' Tahun ' . $diff->m . ' Bulan ' . $diff->d . ' Hari';
    } catch (Throwable $e) {
        return '-';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>DISHUB Kota Bogor - Database Pegawai</title>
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
  <script src="assets/js/daftar-pegawai.js?v=<?= time() ?>" defer></script>
</head>
<body
  data-flash-type="<?= htmlspecialchars($flash_type) ?>"
  data-flash-message="<?= htmlspecialchars($flash_message) ?>"
  data-flash-nama="<?= htmlspecialchars($flash_nama) ?>"
  data-flash-nip="<?= htmlspecialchars($flash_nip) ?>"
  data-edit-flash-type="<?= htmlspecialchars($edit_flash_type) ?>"
  data-edit-flash-message="<?= htmlspecialchars($edit_flash_message) ?>"
  data-edit-flash-nama="<?= htmlspecialchars($edit_flash_nama) ?>"
  data-edit-flash-nip="<?= htmlspecialchars($edit_flash_nip) ?>"
  data-arsip-flash-type="<?= htmlspecialchars($arsip_flash_type) ?>"
  data-arsip-flash-title="<?= htmlspecialchars($arsip_flash_title) ?>"
  data-arsip-flash-message="<?= htmlspecialchars($arsip_flash_message) ?>"
  data-arsip-flash-nama="<?= htmlspecialchars($arsip_flash_nama) ?>"
  data-arsip-flash-nip="<?= htmlspecialchars($arsip_flash_nip) ?>"
>
  <?php include 'header.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h2 class="page-title">Daftar Pegawai</h2>

      <div class="arsip-header-actions">
        <a href="arsip-pegawai.php" class="btn-arsip-nav">
          <svg
            viewBox="0 0 24 24"
            width="15"
            height="15"
            fill="none"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <polyline points="21 8 21 21 3 21 3 8"></polyline>
            <rect x="1" y="3" width="22" height="5"></rect>
            <line x1="10" y1="12" x2="14" y2="12"></line>
          </svg>
          <span>Arsip Pegawai</span>
        </a>

        <a href="tambah-pegawai.php" class="dishub-btn-create">
          <svg
            viewBox="0 0 24 24"
            width="16"
            height="16"
            fill="none"
            stroke="currentColor"
            stroke-width="2.8"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <line x1="12" y1="5" x2="12" y2="19"></line>
            <line x1="5" y1="12" x2="19" y2="12"></line>
          </svg>
          <span>Tambah Pegawai</span>
        </a>
      </div>
    </div>

    <div class="table-container">
      <table class="pegawai-table" id="pegawaiTable">
        <thead>
          <tr>
            <th class="col-no">No</th>
            <th class="col-nip">NIP</th>
            <th class="col-nik">NIK</th>
            <th class="col-nama">Nama Lengkap</th>
            <th class="col-tempat">Tempat Lahir</th>
            <th class="col-tgl">Tanggal Lahir</th>
            <th class="col-jk">Jenis Kelamin</th>
            <th class="col-alamat">Alamat</th>
            <th class="col-email">Email</th>
            <th class="col-telp">No. Telepon</th>
            <th class="col-unit">Unit Kerja (Subag/Seksi/UPTD)</th>
            <th class="col-jabatan">Jabatan</th>
            <th class="col-pangkat">Pangkat / Golongan</th>
            <th class="col-status">Status</th>
            <th class="col-shift">Shift</th>
            <th class="col-tgl-masuk">Tgl. Masuk</th>
            <th class="col-tgl-keluar">Tgl. Keluar</th>
            <th class="col-pensiun">Perkiraan Pensiun (58 Thn)</th>
            <th class="col-masa-kerja">Total Masa Kerja</th>
            <th class="col-aksi">Aksi</th>
          </tr>
        </thead>
        <tbody id="pegawaiTableBody">
          <?php if ($total_pegawai > 0): ?>
            <?php $no = 1; foreach ($pegawai_list as $row): ?>
              <?php
                if (!empty($row['nama_pangkat']) && !empty($row['golongan'])) {
                    $pangkat_text = $row['nama_pangkat'] . ' (' . $row['golongan'] . ')';
                } elseif (!empty($row['nama_pangkat'])) {
                    $pangkat_text = $row['nama_pangkat'];
                } else {
                    $pangkat_text = '-';
                }

                $tgl_lahir_text = '-';
                if (!empty($row['tanggal_lahir']) && $row['tanggal_lahir'] !== '0000-00-00') {
                    try {
                        $tgl_dt = new DateTime($row['tanggal_lahir']);
                        $tgl_lahir_text = $tgl_dt->format('d-m-Y');
                    } catch (Exception $e) {
                        $tgl_lahir_text = $row['tanggal_lahir'];
                    }
                }

                $jk_code = strtoupper(trim($row['jenis_kelamin'] ?? ''));
                $jk_text = ($jk_code === 'L') ? 'Laki-laki' : (($jk_code === 'P') ? 'Perempuan' : '-');

                $statusKepegOriginal = trim((string) ($row['status_kepegawaian'] ?? 'PNS'));
                $statusAliases = [
                    'P3K Penuh Waktu' => 'P3 Penuh Waktu',
                    'P3K Paruh Waktu' => 'P3 Paruh Waktu',
                ];
                $statusKepeg = $statusAliases[$statusKepegOriginal] ?? $statusKepegOriginal;
                if ($statusKepeg === '') {
                    $statusKepeg = 'PNS';
                }

                $statusBadgeClass = 'is-pns';
                if ($statusKepeg === 'CPNS') {
                    $statusBadgeClass = 'is-cpns';
                } elseif (strcasecmp($statusKepeg, 'P3 Penuh Waktu') === 0) {
                    $statusBadgeClass = 'is-p3-penuh';
                } elseif (strcasecmp($statusKepeg, 'P3 Paruh Waktu') === 0) {
                    $statusBadgeClass = 'is-p3-paruh';
                } elseif ($statusKepeg === 'OUTSOURCING') {
                    $statusBadgeClass = 'is-outsourcing';
                }

                $shiftKerja = trim((string) ($row['shift'] ?? 'Non-Shift'));
                if ($shiftKerja === '') {
                    $shiftKerja = 'Non-Shift';
                }

                $tglMasukStr  = formatTanggalIndo($row['tanggal_masuk'] ?? null);
                $tglKeluarRaw = $row['tanggal_keluar'] ?? null;
                $tglKeluarStr = (!empty($tglKeluarRaw) && $tglKeluarRaw !== '0000-00-00')
                    ? formatTanggalIndo($tglKeluarRaw)
                    : 'Aktif';

                $infoPensiun  = hitungInfoPensiun($row['tanggal_lahir'] ?? null);
                $masaKerjaStr = hitungTotalMasaKerja($row['tanggal_masuk'] ?? null, $tglKeluarRaw);
              ?>
              <tr class="data-row">
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nip'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['nik'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['nama'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['tempat_lahir'] ?? '-') ?></td>
                <td><?= htmlspecialchars($tgl_lahir_text) ?></td>
                <td><?= htmlspecialchars($jk_text) ?></td>
                <td><?= htmlspecialchars($row['alamat_rumah'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['no_telepon'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['unit_kerja'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['nama_jabatan'] ?? '-') ?></td>
                <td><?= htmlspecialchars($pangkat_text) ?></td>
                <td>
                  <span class="badge-status <?= $statusBadgeClass ?>">
                    <?= htmlspecialchars($statusKepeg) ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($shiftKerja) ?></td>
                <td><?= htmlspecialchars($tglMasukStr) ?></td>
                <td>
                  <?php if ($tglKeluarStr === 'Aktif'): ?>
                    <span class="badge-aktif">Aktif</span>
                  <?php else: ?>
                    <?= htmlspecialchars($tglKeluarStr) ?>
                  <?php endif; ?>
                </td>
                <td class="cell-pensiun">
                  <strong><?= htmlspecialchars($infoPensiun['tanggal']) ?></strong>
                  <small class="<?= $infoPensiun['sudah_pensiun'] ? 'text-pensiun' : '' ?>">
                    <?= htmlspecialchars($infoPensiun['keterangan']) ?>
                  </small>
                </td>
                <td><strong><?= htmlspecialchars($masaKerjaStr) ?></strong></td>
                <td>
                  <a
                    class="btn-edit-row"
                    href="edit-pegawai.php?id=<?= rawurlencode((string) ($row['row_pk'] ?? '')) ?>"
                    aria-label="Edit data <?= htmlspecialchars($row['nama'] ?? 'pegawai', ENT_QUOTES, 'UTF-8') ?>"
                  >
                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M12 20h9"></path>
                      <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path>
                    </svg>
                    <span>Edit</span>
                  </a>
                  <button
                    type="button"
                    class="btn-archive-row"
                    data-target="<?= htmlspecialchars((string) ($row['row_pk'] ?? '')) ?>"
                    data-nip="<?= htmlspecialchars($row['nip'] ?? '') ?>"
                    data-nama="<?= htmlspecialchars($row['nama'] ?? 'Pegawai') ?>"
                  >
                    <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                      <polyline points="21 8 21 21 3 21 3 8"></polyline>
                      <rect x="1" y="3" width="22" height="5"></rect>
                      <line x1="10" y1="12" x2="14" y2="12"></line>
                    </svg>
                    <span>Arsipkan</span>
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
                      <path d="M10 11v6"></path>
                      <path d="M14 11v6"></path>
                      <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
                    </svg>
                    <span>Hapus</span>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php for ($i = $total_pegawai; $i < 12; $i++): ?>
            <tr class="empty-row">
              <?= str_repeat('<td></td>', 20) ?>
            </tr>
          <?php endfor; ?>
        </tbody>
      </table>
    </div>
  </main>

  <form id="formArsipPegawai" method="POST" action="proses-arsip.php" class="hidden-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="aksi" value="arsipkan">
    <input type="hidden" name="target_id" id="arsipTargetInput" value="">
    <input type="hidden" name="alasan_arsip" id="arsipAlasanInput" value="">
  </form>

  <form id="formHardDelete" method="POST" action="hapus-pegawai.php" class="hidden-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="target_id" id="deleteTargetInput" value="">
  </form>
</body>
</html>