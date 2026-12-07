<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Header anti-cache
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

// 2. Proteksi halaman: Wajib login terlebih dahulu
if (!isset($_SESSION['login']) || $_SESSION['login'] !== true) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/audit-log.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 3. Identitas Admin yang sedang login untuk navbar
$nama_admin = $_SESSION['nama'] ?? 'Admin Dishub';
$role_admin = $_SESSION['role'] ?? 'Administrator';

// 4. Ambil daftar Pangkat / Golongan & Unit Kerja dari database
$pangkat_list = [];
$unit_list    = [];
try {
    $stmtPangkat  = $pdo->query("SELECT id_pangkat, nama_pangkat, golongan FROM tb_pangkat ORDER BY id_pangkat ASC");
    $pangkat_list = $stmtPangkat->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal mengambil data pangkat: ' . $e->getMessage());
}
try {
    $stmtUnit = $pdo->query(
        "SELECT id_unit, nama_subag_seksi_uptd FROM tb_unit_kerja ORDER BY nama_subag_seksi_uptd ASC"
    );
    $unit_list = $stmtUnit->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal mengambil data unit kerja: ' . $e->getMessage());
}

// 5. Ambil pesan flash dari session setelah redirect
$alert_type    = '';
$alert_message = '';
$alert_nama    = '';
$alert_nip     = '';

if (isset($_SESSION['pegawai_flash'])) {
    $alert_type    = $_SESSION['pegawai_flash']['type'] ?? '';
    $alert_message = $_SESSION['pegawai_flash']['message'] ?? '';
    $alert_nama    = $_SESSION['pegawai_flash']['nama'] ?? '';
    $alert_nip     = $_SESSION['pegawai_flash']['nip'] ?? '';
    unset($_SESSION['pegawai_flash']);
}

$opsi_shift = [
    'Non-Shift',
    'Shift 1 (Pagi)',
    'Shift 2 (Siang)',
    'Shift 3 (Malam)',
];

$opsi_status = [
    'P3 Paruh Waktu',
    'P3 Penuh Waktu',
    'CPNS',
    'PNS',
    'Outsourcing',
];

// 6. Proses Simpan Data Pegawai saat form di-SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token         = $_POST['csrf_token'] ?? '';
    $nip                = trim($_POST['nip'] ?? '');
    $nama               = trim($_POST['nama'] ?? '');
    $no_telepon         = trim($_POST['no_telepon'] ?? '');
    $tempat_lahir       = trim($_POST['tempat_lahir'] ?? '');
    $kelas_jabatan      = trim($_POST['kelas_jabatan'] ?? '');
    $alamat_rumah       = trim($_POST['alamat_rumah'] ?? '');
    $jabatan_input      = trim($_POST['jabatan'] ?? '');
    $email              = trim($_POST['email'] ?? '');
    $jenis_kelamin      = trim($_POST['jenis_kelamin'] ?? '');
    $tanggal_lahir      = trim($_POST['tanggal_lahir'] ?? '');
    $id_pangkat         = (isset($_POST['id_pangkat']) && $_POST['id_pangkat'] !== '') ? (int) $_POST['id_pangkat'] : null;
    $id_unit            = (isset($_POST['id_unit']) && $_POST['id_unit'] !== '') ? trim($_POST['id_unit']) : null;
    $nik                = trim($_POST['nik'] ?? '');
    $status_kepegawaian = trim($_POST['status_kepegawaian'] ?? '');
    $shift              = trim($_POST['shift'] ?? '');
    $tanggal_masuk      = trim($_POST['tanggal_masuk'] ?? '');
    $tanggal_keluar     = trim($_POST['tanggal_keluar'] ?? '');

    $unit_exists         = ($id_unit === null);
    $nama_unit_terpilih  = '-';
    foreach ($unit_list as $unit) {
        if ((string) $unit['id_unit'] === $id_unit) {
            $unit_exists        = true;
            $nama_unit_terpilih = $unit['nama_subag_seksi_uptd'];
            break;
        }
    }

    // Validasi tanggal lahir
    $tgl_valid   = true;
    $tahun_wajar = true;
    if ($tanggal_lahir !== '') {
        $dt        = \DateTime::createFromFormat('Y-m-d', $tanggal_lahir);
        $tgl_valid = ($dt !== false && $dt->format('Y-m-d') === $tanggal_lahir);
        if ($tgl_valid) {
            $tahun       = (int) $dt->format('Y');
            $tahun_wajar = ($tahun >= 1940 && $tahun <= (int) date('Y'));
        }
    }

    // Validasi tanggal masuk & keluar kerja
    $dt_masuk    = $tanggal_masuk !== '' ? \DateTime::createFromFormat('Y-m-d', $tanggal_masuk) : false;
    $masuk_valid = ($dt_masuk !== false && $dt_masuk->format('Y-m-d') === $tanggal_masuk);

    $keluar_valid = true;
    if ($tanggal_keluar !== '') {
        $dt_keluar    = \DateTime::createFromFormat('Y-m-d', $tanggal_keluar);
        $keluar_valid = ($dt_keluar !== false && $dt_keluar->format('Y-m-d') === $tanggal_keluar);
    }

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $alert_type    = 'error';
        $alert_message = 'Sesi keamanan kedaluwarsa. Muat ulang halaman, lalu coba lagi.';
    } elseif ($nip === '' || $nama === '') {
        $alert_type    = 'error';
        $alert_message = 'NIP dan Nama Lengkap wajib diisi.';
    } elseif (!ctype_digit($nip) || strlen($nip) > 18) {
        $alert_type    = 'error';
        $alert_message = 'NIP harus berisi angka dan maksimal 18 digit.';
    } elseif ($tempat_lahir === '') {
        $alert_type    = 'error';
        $alert_message = 'Tempat lahir wajib diisi.';
    } elseif ($jenis_kelamin === '' || !in_array($jenis_kelamin, ['L', 'P'], true)) {
        $alert_type    = 'error';
        $alert_message = 'Silakan pilih Jenis Kelamin yang valid.';
    } elseif (!ctype_digit($nik) || strlen($nik) !== 16) {
        $alert_type    = 'error';
        $alert_message = 'NIK harus terdiri dari 16 digit angka.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $alert_type    = 'error';
        $alert_message = 'Format alamat email tidak valid.';
    } elseif (!$tgl_valid || $tanggal_lahir === '' || !$tahun_wajar || $tanggal_lahir > date('Y-m-d')) {
        $alert_type    = 'error';
        $alert_message = 'Tanggal lahir wajib diisi dan harus berada pada rentang yang valid.';
    } elseif (!in_array($status_kepegawaian, $opsi_status, true)) {
        $alert_type    = 'error';
        $alert_message = 'Silakan pilih Status Kepegawaian yang valid.';
    } elseif ($shift === '') {
        $alert_type    = 'error';
        $alert_message = 'Silakan pilih Shift kerja terlebih dahulu.';
    } elseif (!$masuk_valid || $tanggal_masuk > date('Y-m-d')) {
        $alert_type    = 'error';
        $alert_message = 'Tanggal masuk awal kerja wajib diisi dan tidak boleh melebihi hari ini.';
    } elseif (!$keluar_valid) {
        $alert_type    = 'error';
        $alert_message = 'Format tanggal keluar kerja tidak valid.';
    } elseif ($tanggal_keluar !== '' && $tanggal_keluar < $tanggal_masuk) {
        $alert_type    = 'error';
        $alert_message = 'Tanggal keluar kerja tidak boleh lebih awal dari tanggal masuk kerja.';
    } elseif ($id_unit !== null && (!ctype_digit($id_unit) || !$unit_exists)) {
        $alert_type    = 'error';
        $alert_message = 'Unit kerja yang dipilih tidak ditemukan atau tidak valid.';
    } else {
        try {
            $cekNip = $pdo->prepare("SELECT COUNT(*) FROM tb_pegawai WHERE nip = ?");
            $cekNip->execute([$nip]);

            $nikDuplikat = false;
            if ($nik !== '') {
                $cekNik = $pdo->prepare("SELECT COUNT(*) FROM tb_pegawai WHERE nik = ?");
                $cekNik->execute([$nik]);
                $nikDuplikat = ((int) $cekNik->fetchColumn() > 0);
            }

            if ((int) $cekNip->fetchColumn() > 0) {
                $alert_type    = 'error';
                $alert_message = 'NIP tersebut sudah terdaftar di dalam sistem.';
            } elseif ($nikDuplikat) {
                $alert_type    = 'error';
                $alert_message = 'NIK tersebut sudah terdaftar di dalam sistem.';
            } else {
                $pdo->beginTransaction();

                // Cari atau buat data Jabatan di tb_jabatan
                $id_jabatan = null;
                if ($jabatan_input !== '') {
                    $stmtJab = $pdo->prepare("SELECT id_jabatan FROM tb_jabatan WHERE LOWER(nama_jabatan) = LOWER(?) LIMIT 1");
                    $stmtJab->execute([$jabatan_input]);
                    $foundJab = $stmtJab->fetchColumn();

                    if ($foundJab !== false) {
                        $id_jabatan = (int) $foundJab;
                    } else {
                        $jabColsMeta = $pdo->query("SHOW COLUMNS FROM tb_jabatan")->fetchAll(PDO::FETCH_ASSOC);
                        $jabCols     = array_column($jabColsMeta, 'Field');

                        if (in_array('kelas_jabatan', $jabCols, true)) {
                            $insJab = $pdo->prepare("INSERT INTO tb_jabatan (nama_jabatan, kelas_jabatan) VALUES (?, ?)");
                            $insJab->execute([$jabatan_input, $kelas_jabatan !== '' ? $kelas_jabatan : null]);
                        } else {
                            $insJab = $pdo->prepare("INSERT INTO tb_jabatan (nama_jabatan) VALUES (?)");
                            $insJab->execute([$jabatan_input]);
                        }

                        $lastJabId = (int) $pdo->lastInsertId();
                        if ($lastJabId > 0) {
                            $id_jabatan = $lastJabId;
                        }
                    }
                }

                // Cek struktur kolom di tb_pegawai
                $colsMeta  = $pdo->query("SHOW COLUMNS FROM tb_pegawai")->fetchAll(PDO::FETCH_ASSOC);
                $tableCols = array_column($colsMeta, 'Field');

                $insertData = [
                    'nip'                => $nip,
                    'nik'                => $nik !== '' ? $nik : null,
                    'nama'               => $nama,
                    'tempat_lahir'       => $tempat_lahir !== '' ? $tempat_lahir : null,
                    'tanggal_lahir'      => $tanggal_lahir !== '' ? $tanggal_lahir : null,
                    'jenis_kelamin'      => $jenis_kelamin,
                    'alamat_rumah'       => $alamat_rumah !== '' ? $alamat_rumah : null,
                    'email'              => $email !== '' ? $email : null,
                    'no_telepon'         => $no_telepon !== '' ? $no_telepon : null,
                    'id_jabatan'         => $id_jabatan,
                    'id_pangkat'         => $id_pangkat,
                    'id_unit'            => $id_unit !== null ? (int) $id_unit : null,
                    'status_kepegawaian' => $status_kepegawaian,
                    'shift'              => $shift,
                    'tanggal_masuk'      => $tanggal_masuk,
                    'tanggal_keluar'     => $tanggal_keluar !== '' ? $tanggal_keluar : null,
                ];

                if (in_array('kelas_jabatan', $tableCols, true)) {
                    $insertData['kelas_jabatan'] = $kelas_jabatan !== '' ? $kelas_jabatan : null;
                }

                // Tangani kolom NOT NULL lain yang tidak ada di form agar tetap aman
                foreach ($colsMeta as $col) {
                    $field      = $col['Field'];
                    $type       = strtolower($col['Type']);
                    $isRequired = (
                        $col['Null'] === 'NO' &&
                        $col['Default'] === null &&
                        strpos($col['Extra'], 'auto_increment') === false
                    );

                    if ($isRequired && (!isset($insertData[$field]) || $insertData[$field] === null)) {
                        if ($field === 'password') {
                            $insertData[$field] = password_hash($nip, PASSWORD_DEFAULT);
                        } elseif (preg_match("/^enum\('([^']+)'/", $type, $m)) {
                            $insertData[$field] = $m[1];
                        } elseif (preg_match('/int|decimal|float|double/', $type)) {
                            $insertData[$field] = 0;
                        } elseif (strpos($type, 'date') !== false) {
                            $insertData[$field] = date('Y-m-d');
                        } else {
                            $insertData[$field] = '-';
                        }
                    }
                }

                $finalData = array_filter(
                    $insertData,
                    fn($key) => in_array($key, $tableCols, true),
                    ARRAY_FILTER_USE_KEY
                );

                $columns      = implode(', ', array_keys($finalData));
                $placeholders = implode(', ', array_fill(0, count($finalData), '?'));

                $sqlInsert  = "INSERT INTO tb_pegawai ($columns) VALUES ($placeholders)";
                $stmtInsert = $pdo->prepare($sqlInsert);
                $stmtInsert->execute(array_values($finalData));

                // Commit transaksi terlebih dahulu sebelum mencatat audit log
                $pdo->commit();

                if (function_exists('catatAktivitas')) {
                    $aktor = $_SESSION['nama'] ?? 'Admin';
                    catatAktivitas(
                        $pdo,
                        'Tambah Data',
                        'Menambahkan Data Pegawai Baru',
                        $aktor . ' Menambahkan Data Pegawai Baru ' . $nama,
                        $nip,
                        $nama,
                        [
                            'Status Kepegawaian' => $status_kepegawaian,
                            'Shift'              => $shift,
                            'Tanggal Masuk'      => $tanggal_masuk,
                            'Unit Kerja'         => $nama_unit_terpilih,
                            'Jabatan'            => $jabatan_input !== '' ? $jabatan_input : '-',
                            'Jenis Kelamin'      => $jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
                        ]
                    );
                }

                $_SESSION['pegawai_flash'] = [
                    'type'    => 'success',
                    'message' => 'Data kepegawaian telah tercatat ke dalam sistem.',
                    'nama'    => $nama,
                    'nip'     => $nip,
                ];
                session_write_close();
                header('Location: tambah-pegawai.php');
                exit;
            }
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal menambah pegawai: ' . $e->getMessage());

            $alert_type = 'error';
            $sqlState   = ($e instanceof PDOException) ? (string) $e->getCode() : '';

            if ($sqlState === '23000') {
                $alert_message = 'Data pegawai sudah terdaftar atau referensi pilihan tidak valid.';
            } elseif ($sqlState === '22001' || $sqlState === '01000') {
                $alert_message = 'Ada isian yang terlalu panjang atau formatnya tidak sesuai. Periksa kembali formulir Anda.';
            } else {
                $alert_message = 'Terjadi kendala saat menyimpan data. Silakan periksa kembali seluruh isian formulir.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DISHUB Kota Bogor - Tambah Data Pegawai</title>
  <link rel="icon" type="image/png" href="assets/img/banner-dishub.png">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <link rel="stylesheet" href="assets/css/tambah-pegawai.css?v=<?= time() ?>">
</head>
<body
  data-alert-type="<?= htmlspecialchars($alert_type) ?>"
  data-alert-message="<?= htmlspecialchars($alert_message) ?>"
  data-alert-nama="<?= htmlspecialchars($alert_nama) ?>"
  data-alert-nip="<?= htmlspecialchars($alert_nip) ?>"
>

  <?php require __DIR__ . '/header.php'; ?>

  <main class="main-wrapper">
    <div class="form-card">
      <h1 class="form-card-title">Tambah Data Pegawai</h1>

      <form method="POST" action="" id="formTambahPegawai" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-grid">
          <div class="form-group">
            <label for="nik">NIK</label>
            <input type="text" id="nik" name="nik" inputmode="numeric" maxlength="16" placeholder="Masukan NIK"
                   value="<?= htmlspecialchars($_POST['nik'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label for="nip">NIP</label>
            <input type="text" id="nip" name="nip" inputmode="numeric" maxlength="18" placeholder="Masukkan NIP"
                   value="<?= htmlspecialchars($_POST['nip'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="jabatan">Jabatan</label>
            <input type="text" id="jabatan" name="jabatan" placeholder="Masukan Jabatan"
                   value="<?= htmlspecialchars($_POST['jabatan'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" placeholder="Masukan Nama"
                   value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="Masukan Email"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label for="no_telepon">Nomor Telepon</label>
            <input type="tel" id="no_telepon" name="no_telepon" inputmode="numeric" placeholder="08xxxxxxxxxx"
                   value="<?= htmlspecialchars($_POST['no_telepon'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label for="jenis_kelamin">Jenis Kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin" required>
              <option value="" disabled <?= empty($_POST['jenis_kelamin']) ? 'selected' : '' ?>>Pilih Jenis Kelamin</option>
              <option value="L" <?= (($_POST['jenis_kelamin'] ?? '') === 'L') ? 'selected' : '' ?>>Laki-laki</option>
              <option value="P" <?= (($_POST['jenis_kelamin'] ?? '') === 'P') ? 'selected' : '' ?>>Perempuan</option>
            </select>
          </div>

          <div class="form-group">
            <label for="tempat_lahir">Tempat Lahir</label>
            <input type="text" id="tempat_lahir" name="tempat_lahir" placeholder="Masukan Tempat Lahir"
                   value="<?= htmlspecialchars($_POST['tempat_lahir'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="tanggal_lahir">Tanggal Lahir</label>
            <input type="date" id="tanggal_lahir" name="tanggal_lahir"
                   value="<?= htmlspecialchars($_POST['tanggal_lahir'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="id_unit">Unit Kerja</label>
            <select id="id_unit" name="id_unit">
              <option value="">Pilih Unit Kerja</option>
              <?php foreach ($unit_list as $unit): ?>
                <?php $unit_id = (string) $unit['id_unit']; ?>
                <option value="<?= htmlspecialchars($unit_id, ENT_QUOTES, 'UTF-8') ?>" <?= (($_POST['id_unit'] ?? '') === $unit_id) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($unit['nama_subag_seksi_uptd'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="kelas_jabatan">Kelas Jabatan</label>
            <input type="text" id="kelas_jabatan" name="kelas_jabatan" placeholder="Masukan Kelas Jabatan"
                   value="<?= htmlspecialchars($_POST['kelas_jabatan'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label for="id_pangkat">Pangkat / Golongan</label>
            <select id="id_pangkat" name="id_pangkat">
              <option value="" disabled <?= empty($_POST['id_pangkat']) ? 'selected' : '' ?>>Pilih Pangkat / Golongan</option>
              <?php foreach ($pangkat_list as $pg): ?>
                <?php
                  $pg_id    = (string) $pg['id_pangkat'];
                  $pg_label = !empty($pg['golongan'])
                      ? $pg['nama_pangkat'] . ' (' . $pg['golongan'] . ')'
                      : $pg['nama_pangkat'];
                ?>
                <option value="<?= htmlspecialchars($pg_id) ?>" <?= (($_POST['id_pangkat'] ?? '') === $pg_id) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($pg_label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="status_kepegawaian">Status Kepegawaian</label>
            <select id="status_kepegawaian" name="status_kepegawaian" required>
              <option value="" disabled <?= empty($_POST['status_kepegawaian']) ? 'selected' : '' ?>>Pilih Status Kepegawaian</option>
              <?php foreach ($opsi_status as $status): ?>
                <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= (($_POST['status_kepegawaian'] ?? '') === $status) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
        </div>

          <div class="form-group">
            <label for="shift">Shift Kerja</label>
            <select id="shift" name="shift" required>
              <option value="" disabled <?= empty($_POST['shift']) ? 'selected' : '' ?>>Pilih Shift Kerja</option>
              <?php foreach ($opsi_shift as $s): ?>
                <option value="<?= htmlspecialchars($s) ?>" <?= (($_POST['shift'] ?? '') === $s) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($s) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="tanggal_masuk">Tanggal Masuk Awal Kerja</label>
            <input type="date" id="tanggal_masuk" name="tanggal_masuk"
                   value="<?= htmlspecialchars($_POST['tanggal_masuk'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="tanggal_keluar">Tanggal Keluar Kerja</label>
            <input type="date" id="tanggal_keluar" name="tanggal_keluar"
                   value="<?= htmlspecialchars($_POST['tanggal_keluar'] ?? '') ?>">
            <span class="field-hint">Kosongkan jika pegawai masih aktif bekerja.</span>
          </div>

          <div class="form-group">
            <label for="preview_pensiun">Perkiraan Pensiun (Maks. 58 Tahun)</label>
            <input type="text" id="preview_pensiun" class="input-readonly-calc" readonly
                   value="Otomatis dari tanggal lahir">
          </div>

          <div class="form-group">
            <label for="preview_masa_kerja">Total Masa Kerja</label>
            <input type="text" id="preview_masa_kerja" class="input-readonly-calc" readonly
                   value="Otomatis dari tanggal masuk kerja">
          </div>

          <div class="form-group form-group-alamat">
            <div class="alamat-label-row">
              <label for="alamat_rumah">Alamat</label>
              <button type="button" id="btnToggleMap" class="btn-toggle-map" aria-expanded="false">
                <i class="fa-solid fa-location-dot"></i>
                <span id="btnToggleMapText">Pilih Titik Peta</span>
              </button>
            </div>

            <input type="text" id="alamat_rumah" name="alamat_rumah" placeholder="Masukan Alamat atau pilih titik di peta"
                   value="<?= htmlspecialchars($_POST['alamat_rumah'] ?? '') ?>">

            <div id="mapPickerDrawer" class="map-picker-drawer" hidden>
              <div class="map-search-bar">
                <input type="text" id="mapSearchInput" placeholder="Cari jalan, kelurahan, atau patokan di Bogor...">
                <button type="button" id="btnMapSearch" class="btn-map-search">Cari</button>
              </div>
              <div id="alamatMap"></div>
              <div class="map-picker-footer">
                <span id="mapPickerStatus">Klik pada peta atau geser pin untuk mengisi alamat otomatis.</span>
              </div>
            </div>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn-submit">SUBMIT</button>
        </div>
      </form>
    </div>
  </main>

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script src="assets/js/tambah-pegawai.js?v=<?= time() ?>"></script>
</body>
</html>