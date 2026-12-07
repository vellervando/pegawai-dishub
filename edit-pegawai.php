<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/audit-log.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function getEditTableColumns(PDO $pdo, string $table): array
{
    try {
        return $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        return [];
    }
}

$columns  = getEditTableColumns($pdo, 'tb_pegawai');
$jabCols  = getEditTableColumns($pdo, 'tb_jabatan');
$unitCols = getEditTableColumns($pdo, 'tb_unit_kerja');

$pk_col = in_array('id_pegawai', $columns, true)
    ? 'id_pegawai'
    : (in_array('id', $columns, true) ? 'id' : 'nip');

$target_id = trim($_GET['id'] ?? $_POST['target_id'] ?? '');
if ($target_id === '') {
    header('Location: data-pegawai.php');
    exit;
}

$hasPegKelas = in_array('kelas_jabatan', $columns, true);
$hasJabKelas = in_array('kelas_jabatan', $jabCols, true);

if ($hasPegKelas && $hasJabKelas) {
    $kelasSelect = 'COALESCE(p.kelas_jabatan, j.kelas_jabatan) AS jabatan_kelas';
} elseif ($hasPegKelas) {
    $kelasSelect = 'p.kelas_jabatan AS jabatan_kelas';
} elseif ($hasJabKelas) {
    $kelasSelect = 'j.kelas_jabatan AS jabatan_kelas';
} else {
    $kelasSelect = 'NULL AS jabatan_kelas';
}

$jabNamaSelect = in_array('nama_jabatan', $jabCols, true)
    ? 'j.nama_jabatan AS jabatan_nama'
    : 'NULL AS jabatan_nama';

$pegUnitCol = in_array('id_unit', $columns, true)
    ? 'id_unit'
    : (in_array('id_unit_kerja', $columns, true) ? 'id_unit_kerja' : null);

$unitPkCol = in_array('id_unit', $unitCols, true)
    ? 'id_unit'
    : (in_array('id_unit_kerja', $unitCols, true) ? 'id_unit_kerja' : null);

$unitNameCol = null;
foreach (['nama_subag_seksi_uptd', 'nama_unit_kerja', 'nama_unit', 'unit_kerja'] as $candidate) {
    if (in_array($candidate, $unitCols, true)) {
        $unitNameCol = $candidate;
        break;
    }
}

$pegawai      = null;
$pangkat_list = [];
$unit_list    = [];

try {
    $sqlPegawai = "SELECT p.*, p.`$pk_col` AS row_pk, $jabNamaSelect, $kelasSelect
                   FROM tb_pegawai p
                   LEFT JOIN tb_jabatan j ON p.id_jabatan = j.id_jabatan
                   WHERE p.`$pk_col` = ? LIMIT 1";
    $stmtPegawai = $pdo->prepare($sqlPegawai);
    $stmtPegawai->execute([$target_id]);
    $pegawai = $stmtPegawai->fetch();

    $pangkat_list = $pdo->query(
        "SELECT id_pangkat, nama_pangkat, golongan FROM tb_pangkat ORDER BY id_pangkat ASC"
    )->fetchAll();

    if ($unitPkCol && $unitNameCol) {
        $unit_list = $pdo->query(
            "SELECT `$unitPkCol` AS id_unit, `$unitNameCol` AS nama_unit
             FROM tb_unit_kerja
             ORDER BY `$unitNameCol` ASC"
        )->fetchAll();
    }
} catch (Throwable $e) {
    error_log('Error memuat halaman edit-pegawai.php: ' . $e->getMessage());
    $_SESSION['pegawai_edit_flash'] = [
        'type'    => 'error',
        'message' => 'Gagal memuat data pegawai dari database.',
    ];
    session_write_close();
    header('Location: data-pegawai.php');
    exit;
}

if (!$pegawai) {
    $_SESSION['pegawai_edit_flash'] = [
        'type'    => 'error',
        'message' => 'Data pegawai tidak ditemukan.',
    ];
    session_write_close();
    header('Location: data-pegawai.php');
    exit;
}

$current_unit_val = $pegUnitCol ? (string) ($pegawai[$pegUnitCol] ?? '') : '';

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

$status_awal = trim((string) ($pegawai['status_kepegawaian'] ?? 'PNS'));
$status_alias = [
    'P3K Penuh Waktu' => 'P3 Penuh Waktu',
    'P3K Paruh Waktu' => 'P3 Paruh Waktu',
];
$status_awal = $status_alias[$status_awal] ?? $status_awal;

$form = [
    'nip'                => $pegawai['nip'] ?? '',
    'nik'                => $pegawai['nik'] ?? '',
    'nama'               => $pegawai['nama'] ?? '',
    'tempat_lahir'       => $pegawai['tempat_lahir'] ?? '',
    'tanggal_lahir'      => $pegawai['tanggal_lahir'] ?? '',
    'jenis_kelamin'      => $pegawai['jenis_kelamin'] ?? '',
    'email'              => $pegawai['email'] ?? '',
    'no_telepon'         => $pegawai['no_telepon'] ?? '',
    'alamat_rumah'       => $pegawai['alamat_rumah'] ?? '',
    'jabatan'            => $pegawai['jabatan_nama'] ?? '',
    'kelas_jabatan'      => $pegawai['jabatan_kelas'] ?? '',
    'id_pangkat'         => (string) ($pegawai['id_pangkat'] ?? ''),
    'id_unit'            => $current_unit_val,
    'status_kepegawaian' => in_array($status_awal, $opsi_status, true) ? $status_awal : 'PNS',
    'shift'              => $pegawai['shift'] ?? 'Non-Shift',
    'tanggal_masuk'      => $pegawai['tanggal_masuk'] ?? '',
    'tanggal_keluar'     => $pegawai['tanggal_keluar'] ?? '',
];
$alert_type    = '';
$alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $key => $value) {
        $form[$key] = trim($_POST[$key] ?? '');
    }

    $nip                = $form['nip'];
    $nama               = $form['nama'];
    $nik                = $form['nik'];
    $tanggal_lahir      = $form['tanggal_lahir'];
    $jenis_kelamin      = $form['jenis_kelamin'];
    $email              = $form['email'];
    $status_kepegawaian = $form['status_kepegawaian'];
    $shift              = $form['shift'];
    $tanggal_masuk      = $form['tanggal_masuk'];
    $tanggal_keluar     = $form['tanggal_keluar'];

    $tgl          = $tanggal_lahir === '' ? false : DateTime::createFromFormat('Y-m-d', $tanggal_lahir);
    $tanggalValid = $tgl !== false && $tgl->format('Y-m-d') === $tanggal_lahir;

    $dtMasuk    = $tanggal_masuk === '' ? false : DateTime::createFromFormat('Y-m-d', $tanggal_masuk);
    $masukValid = $dtMasuk !== false && $dtMasuk->format('Y-m-d') === $tanggal_masuk;

    $keluarValid = true;
    if ($tanggal_keluar !== '') {
        $dtKeluar    = DateTime::createFromFormat('Y-m-d', $tanggal_keluar);
        $keluarValid = $dtKeluar !== false && $dtKeluar->format('Y-m-d') === $tanggal_keluar;
    }

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $alert_message = 'Sesi keamanan kedaluwarsa. Muat ulang halaman, lalu coba lagi.';
    } elseif ($nip === '' || $nama === '') {
        $alert_message = 'NIP dan Nama Lengkap wajib diisi.';
    } elseif (!ctype_digit($nip) || strlen($nip) > 18) {
        $alert_message = 'NIP harus berisi angka dan maksimal 18 digit.';
    } elseif ($form['tempat_lahir'] === '') {
        $alert_message = 'Tempat lahir wajib diisi.';
    } elseif ($jenis_kelamin !== 'L' && $jenis_kelamin !== 'P') {
        $alert_message = 'Silakan pilih jenis kelamin yang valid.';
    } elseif (!ctype_digit($nik) || strlen($nik) !== 16) {
        $alert_message = 'NIK harus terdiri dari 16 digit angka.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $alert_message = 'Format alamat email tidak valid.';
    } elseif (!$tanggalValid || $tanggal_lahir < '1940-01-01' || $tanggal_lahir > date('Y-m-d')) {
        $alert_message = 'Tanggal lahir tidak valid. Pastikan tanggal berada pada rentang yang sesuai.';
    } elseif (!in_array($status_kepegawaian, $opsi_status, true)) {
        $alert_message = 'Silakan pilih Status Kepegawaian yang valid.';
    } elseif ($shift === '') {
        $alert_message = 'Silakan pilih Shift kerja yang valid.';
    } elseif (!$masukValid || $tanggal_masuk > date('Y-m-d')) {
        $alert_message = 'Tanggal masuk awal kerja wajib diisi dan tidak boleh melebihi hari ini.';
    } elseif (!$keluarValid) {
        $alert_message = 'Format tanggal keluar kerja tidak valid.';
    } elseif ($tanggal_keluar !== '' && $tanggal_keluar < $tanggal_masuk) {
        $alert_message = 'Tanggal keluar kerja tidak boleh lebih awal dari tanggal masuk kerja.';
    } elseif ($form['id_unit'] !== '' && !ctype_digit($form['id_unit'])) {
        $alert_message = 'Unit kerja yang dipilih tidak valid.';
    } else {
        try {
            $cekNip = $pdo->prepare("SELECT COUNT(*) FROM tb_pegawai WHERE nip = ? AND `$pk_col` <> ?");
            $cekNip->execute([$nip, $target_id]);

            $cekNik = $pdo->prepare("SELECT COUNT(*) FROM tb_pegawai WHERE nik = ? AND `$pk_col` <> ?");
            $cekNik->execute([$nik, $target_id]);

            $unitExists = true;
            if ($form['id_unit'] !== '' && $unitPkCol) {
                $cekUnit = $pdo->prepare("SELECT COUNT(*) FROM tb_unit_kerja WHERE `$unitPkCol` = ?");
                $cekUnit->execute([$form['id_unit']]);
                $unitExists = (int) $cekUnit->fetchColumn() > 0;
            }

            if ((int) $cekNip->fetchColumn() > 0) {
                $alert_message = 'NIP tersebut sudah digunakan pegawai lain.';
            } elseif ((int) $cekNik->fetchColumn() > 0) {
                $alert_message = 'NIK tersebut sudah digunakan pegawai lain.';
            } elseif (!$unitExists) {
                $alert_message = 'Unit kerja yang dipilih tidak ditemukan.';
            } elseif ($form['id_pangkat'] !== '' && !ctype_digit($form['id_pangkat'])) {
                $alert_message = 'Pangkat / golongan yang dipilih tidak valid.';
            } else {
                if ($form['id_pangkat'] !== '') {
                    $cekPangkat = $pdo->prepare("SELECT COUNT(*) FROM tb_pangkat WHERE id_pangkat = ?");
                    $cekPangkat->execute([$form['id_pangkat']]);
                    if ((int) $cekPangkat->fetchColumn() === 0) {
                        $alert_message = 'Pangkat / golongan yang dipilih tidak ditemukan.';
                    }
                }

                if ($alert_message === '') {
                    $pdo->beginTransaction();

                    $id_jabatan = null;
                    if ($form['jabatan'] !== '') {
                        $stmtJabatan = $pdo->prepare(
                            "SELECT id_jabatan FROM tb_jabatan WHERE LOWER(nama_jabatan) = LOWER(?) LIMIT 1"
                        );
                        $stmtJabatan->execute([$form['jabatan']]);
                        $foundJabatan = $stmtJabatan->fetchColumn();

                        if ($foundJabatan !== false) {
                            $id_jabatan = (int) $foundJabatan;
                            if ($hasJabKelas) {
                                $updateKelas = $pdo->prepare(
                                    "UPDATE tb_jabatan SET kelas_jabatan = ? WHERE id_jabatan = ?"
                                );
                                $updateKelas->execute([
                                    $form['kelas_jabatan'] !== '' ? $form['kelas_jabatan'] : null,
                                    $id_jabatan,
                                ]);
                            }
                        } else {
                            if ($hasJabKelas) {
                                $insertJabatan = $pdo->prepare(
                                    "INSERT INTO tb_jabatan (nama_jabatan, kelas_jabatan) VALUES (?, ?)"
                                );
                                $insertJabatan->execute([
                                    $form['jabatan'],
                                    $form['kelas_jabatan'] !== '' ? $form['kelas_jabatan'] : null,
                                ]);
                            } else {
                                $insertJabatan = $pdo->prepare(
                                    "INSERT INTO tb_jabatan (nama_jabatan) VALUES (?)"
                                );
                                $insertJabatan->execute([$form['jabatan']]);
                            }
                            $id_jabatan = (int) $pdo->lastInsertId();
                        }
                    }

                    $updateData = [
                        'nip'                => $nip,
                        'nik'                => $nik,
                        'nama'               => $nama,
                        'tempat_lahir'       => $form['tempat_lahir'],
                        'tanggal_lahir'      => $tanggal_lahir,
                        'jenis_kelamin'      => $jenis_kelamin,
                        'alamat_rumah'       => $form['alamat_rumah'] !== '' ? $form['alamat_rumah'] : null,
                        'email'              => $email !== '' ? $email : null,
                        'no_telepon'         => $form['no_telepon'] !== '' ? $form['no_telepon'] : null,
                        'id_jabatan'         => $id_jabatan,
                        'id_pangkat'         => $form['id_pangkat'] !== '' ? (int) $form['id_pangkat'] : null,
                        'status_kepegawaian' => $status_kepegawaian,
                        'shift'              => $shift,
                        'tanggal_masuk'      => $tanggal_masuk,
                        'tanggal_keluar'     => $tanggal_keluar !== '' ? $tanggal_keluar : null,
                    ];

                    if ($pegUnitCol) {
                        $updateData[$pegUnitCol] = $form['id_unit'] !== '' ? (int) $form['id_unit'] : null;
                    }

                    if ($hasPegKelas) {
                        $updateData['kelas_jabatan'] = $form['kelas_jabatan'] !== ''
                            ? $form['kelas_jabatan']
                            : null;
                    }

                    $updateData = array_filter(
                        $updateData,
                        static function ($key) use ($columns) {
                            return in_array($key, $columns, true);
                        },
                        ARRAY_FILTER_USE_KEY
                    );

                    $setClause = implode(', ', array_map(
                        static function ($column) {
                            return "`$column` = ?";
                        },
                        array_keys($updateData)
                    ));

                    $stmtUpdate = $pdo->prepare(
                        "UPDATE tb_pegawai SET $setClause WHERE `$pk_col` = ?"
                    );
                    $stmtUpdate->execute(array_merge(array_values($updateData), [$target_id]));

                    $pdo->commit();

                    if (function_exists('catatAktivitas')) {
                        $pangkatMap = [];
                        foreach ($pangkat_list as $pg) {
                            $pangkatMap[(string) $pg['id_pangkat']] = !empty($pg['golongan'])
                                ? $pg['nama_pangkat'] . ' (' . $pg['golongan'] . ')'
                                : $pg['nama_pangkat'];
                        }

                        $unitMap = [];
                        foreach ($unit_list as $u) {
                            $unitMap[(string) $u['id_unit']] = $u['nama_unit'];
                        }

                        $oldJk = ($pegawai['jenis_kelamin'] ?? '') === 'L'
                            ? 'Laki-laki'
                            : (($pegawai['jenis_kelamin'] ?? '') === 'P' ? 'Perempuan' : '-');
                        $newJk = $jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan';

                        $bandingField = [
                            'Nama'               => [(string) ($pegawai['nama'] ?? ''), $nama],
                            'NIP'                => [(string) ($pegawai['nip'] ?? ''), $nip],
                            'NIK'                => [(string) ($pegawai['nik'] ?? ''), $nik],
                            'Jabatan'            => [(string) ($pegawai['jabatan_nama'] ?? ''), $form['jabatan']],
                            'Kelas Jabatan'      => [(string) ($pegawai['jabatan_kelas'] ?? ''), $form['kelas_jabatan']],
                            'Unit Kerja'         => [
                                $unitMap[$current_unit_val] ?? '-',
                                $unitMap[$form['id_unit']] ?? '-',
                            ],
                            'Pangkat / Golongan' => [
                                $pangkatMap[(string) ($pegawai['id_pangkat'] ?? '')] ?? '-',
                                $pangkatMap[$form['id_pangkat']] ?? '-',
                            ],
                            'Status Kepegawaian' => [(string) ($pegawai['status_kepegawaian'] ?? ''), $status_kepegawaian],
                            'Shift'              => [(string) ($pegawai['shift'] ?? ''), $shift],
                            'Tanggal Masuk'      => [(string) ($pegawai['tanggal_masuk'] ?? ''), $tanggal_masuk],
                            'Tanggal Keluar'     => [(string) ($pegawai['tanggal_keluar'] ?? ''), $tanggal_keluar],
                            'Jenis Kelamin'      => [$oldJk, $newJk],
                            'Tempat Lahir'       => [(string) ($pegawai['tempat_lahir'] ?? ''), $form['tempat_lahir']],
                            'Tanggal Lahir'      => [(string) ($pegawai['tanggal_lahir'] ?? ''), $tanggal_lahir],
                            'Nomor Telepon'      => [(string) ($pegawai['no_telepon'] ?? ''), $form['no_telepon']],
                            'Email'              => [(string) ($pegawai['email'] ?? ''), $email],
                            'Alamat'             => [(string) ($pegawai['alamat_rumah'] ?? ''), $form['alamat_rumah']],
                        ];

                        $fieldBerubah    = [];
                        $detailPerubahan = [];
                        foreach ($bandingField as $label => [$lama, $baru]) {
                            if (trim($lama) !== trim($baru)) {
                                $fieldBerubah[] = $label;
                                $detailPerubahan[$label] = ($lama !== '' ? $lama : '-') . ' → ' . ($baru !== '' ? $baru : '-');
                            }
                        }

                        $aktor = $_SESSION['nama'] ?? 'Admin';
                        if (!empty($fieldBerubah)) {
                            $ringkasan = count($fieldBerubah) <= 3
                                ? implode(', ', $fieldBerubah)
                                : implode(', ', array_slice($fieldBerubah, 0, 3)) . ' dll.';
                            $deskripsiLog = $aktor . ' Memperbarui data ' . $ringkasan . ' ' . $nama;
                        } else {
                            $deskripsiLog = $aktor . ' Memperbarui Data Pegawai ' . $nama;
                        }

                        catatAktivitas(
                            $pdo,
                            'Edit Data',
                            'Memperbarui Data Pegawai',
                            $deskripsiLog,
                            $nip,
                            $nama,
                            $detailPerubahan
                        );
                    }

                    $_SESSION['pegawai_edit_flash'] = [
                        'type'    => 'success',
                        'message' => 'Data pegawai berhasil diperbarui.',
                        'nama'    => $nama,
                        'nip'     => $nip,
                    ];
                    session_write_close();
                    header('Location: data-pegawai.php');
                    exit;
                }
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gagal mengedit data pegawai: ' . $e->getMessage());
            $alert_message = $e instanceof PDOException && (string) $e->getCode() === '23000'
                ? 'NIP, NIK, atau pilihan referensi sudah digunakan atau tidak valid.'
                : 'Terjadi kendala saat memperbarui data. Silakan periksa kembali isian formulir.';
        }
    }

    if ($alert_message !== '') {
        $alert_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DISHUB Kota Bogor - Edit Data Pegawai</title>
  <link rel="icon" type="image/png" href="assets/img/banner-dishub.png">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <link rel="stylesheet" href="assets/css/tambah-pegawai.css?v=<?= time() ?>">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body
  data-alert-type="<?= htmlspecialchars($alert_type, ENT_QUOTES, 'UTF-8') ?>"
  data-alert-message="<?= htmlspecialchars($alert_message, ENT_QUOTES, 'UTF-8') ?>"
  data-alert-action="updated"
>
  <?php require __DIR__ . '/header.php'; ?>

  <main class="main-wrapper">
    <div class="form-card">
      <h1 class="form-card-title">Edit Data Pegawai</h1>
      <form method="POST" action="edit-pegawai.php?id=<?= rawurlencode((string) $pegawai['row_pk']) ?>" id="formTambahPegawai" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="target_id" value="<?= htmlspecialchars((string) $pegawai['row_pk'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="form-grid">
          <div class="form-group">
            <label for="nip">NIP</label>
            <input type="text" id="nip" name="nip" inputmode="numeric" maxlength="18" value="<?= htmlspecialchars($form['nip'], ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="form-group">
            <label for="jabatan">Jabatan</label>
            <input type="text" id="jabatan" name="jabatan" value="<?= htmlspecialchars($form['jabatan'], ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="form-group">
            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($form['nama'], ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($form['email'], ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="form-group">
            <label for="no_telepon">Nomor Telepon</label>
            <input type="tel" id="no_telepon" name="no_telepon" inputmode="numeric" value="<?= htmlspecialchars($form['no_telepon'], ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="form-group">
            <label for="jenis_kelamin">Jenis Kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin" required>
              <option value="">Pilih Jenis Kelamin</option>
              <option value="L" <?= $form['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
              <option value="P" <?= $form['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
            </select>
          </div>
          <div class="form-group">
            <label for="tempat_lahir">Tempat Lahir</label>
            <input type="text" id="tempat_lahir" name="tempat_lahir" value="<?= htmlspecialchars($form['tempat_lahir'], ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="form-group">
            <label for="tanggal_lahir">Tanggal Lahir</label>
            <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="<?= htmlspecialchars($form['tanggal_lahir'], ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="form-group">
            <label for="id_unit">Unit Kerja</label>
            <select id="id_unit" name="id_unit">
              <option value="">Pilih Unit Kerja</option>
              <?php foreach ($unit_list as $unit): ?>
                <?php $unit_id = (string) $unit['id_unit']; ?>
                <option value="<?= htmlspecialchars($unit_id, ENT_QUOTES, 'UTF-8') ?>" <?= $form['id_unit'] === $unit_id ? 'selected' : '' ?>>
                  <?= htmlspecialchars($unit['nama_unit'], ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="kelas_jabatan">Kelas Jabatan</label>
            <input type="text" id="kelas_jabatan" name="kelas_jabatan" value="<?= htmlspecialchars($form['kelas_jabatan'], ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div class="form-group">
            <label for="id_pangkat">Pangkat / Golongan</label>
            <select id="id_pangkat" name="id_pangkat">
              <option value="">Pilih Pangkat / Golongan</option>
              <?php foreach ($pangkat_list as $pg): ?>
                <?php
                  $pg_id    = (string) $pg['id_pangkat'];
                  $pg_label = !empty($pg['golongan'])
                      ? $pg['nama_pangkat'] . ' (' . $pg['golongan'] . ')'
                      : $pg['nama_pangkat'];
                ?>
                <option value="<?= htmlspecialchars($pg_id, ENT_QUOTES, 'UTF-8') ?>" <?= $form['id_pangkat'] === $pg_id ? 'selected' : '' ?>>
                  <?= htmlspecialchars($pg_label, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="status_kepegawaian">Status Kepegawaian</label>
            <select id="status_kepegawaian" name="status_kepegawaian" required>
              <option value="" disabled <?= empty($form['status_kepegawaian']) ? 'selected' : '' ?>>Pilih Status Kepegawaian</option>
              <?php foreach ($opsi_status as $st): ?>
                <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= $form['status_kepegawaian'] === $st ? 'selected' : '' ?>>
                  <?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="shift">Shift Kerja</label>
            <select id="shift" name="shift" required>
              <?php foreach ($opsi_shift as $s): ?>
                <option value="<?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>" <?= $form['shift'] === $s ? 'selected' : '' ?>>
                  <?= htmlspecialchars($s, ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="tanggal_masuk">Tanggal Masuk Awal Kerja</label>
            <input type="date" id="tanggal_masuk" name="tanggal_masuk" value="<?= htmlspecialchars($form['tanggal_masuk'], ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
          <div class="form-group">
            <label for="tanggal_keluar">Tanggal Keluar Kerja</label>
            <input type="date" id="tanggal_keluar" name="tanggal_keluar" value="<?= htmlspecialchars($form['tanggal_keluar'], ENT_QUOTES, 'UTF-8') ?>">
            <span class="field-hint">Kosongkan jika pegawai masih aktif bekerja.</span>
          </div>
          <div class="form-group">
            <label for="preview_pensiun">Perkiraan Pensiun (Maks. 58 Tahun)</label>
            <input type="text" id="preview_pensiun" class="input-readonly-calc" readonly
                   value="Otomatis dari tanggal lahir">
          </div>
          <div class="form-group">
            <label for="preview_masa_kerja">Total Masa Kerja</label>
            <input type="text" id="preview_masa_kerja" class="input-readonly-calc" readonly value="Otomatis dari tanggal masuk kerja">
          </div>
          <div class="form-group form-group-alamat">
            <div class="alamat-label-row">
              <label for="alamat_rumah">Alamat</label>
              <button type="button" id="btnToggleMap" class="btn-toggle-map" aria-expanded="false">
                <i class="fa-solid fa-location-dot"></i>
                <span id="btnToggleMapText">Pilih Titik Peta</span>
              </button>
            </div>
            <input type="text" id="alamat_rumah" name="alamat_rumah" placeholder="Masukan Alamat atau pilih titik di peta" value="<?= htmlspecialchars($form['alamat_rumah'], ENT_QUOTES, 'UTF-8') ?>">
            <div id="mapPickerDrawer" class="map-picker-drawer" hidden>
              <div class="map-search-bar">
                <input type="text" id="mapSearchInput" placeholder="Cari alamat, kelurahan, kota di seluruh Indonesia...">
                <button type="button" id="btnMapSearch" class="btn-map-search">Cari</button>
              </div>
              <div id="alamatMap"></div>
              <div class="map-picker-footer">
                <span id="mapPickerStatus">Klik pada peta atau geser pin untuk mengisi alamat otomatis.</span>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label for="nik">NIK</label>
            <input type="text" id="nik" name="nik" inputmode="numeric" maxlength="16" value="<?= htmlspecialchars($form['nik'], ENT_QUOTES, 'UTF-8') ?>" required>
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn-submit">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </main>

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script src="assets/js/tambah-pegawai.js?v=<?= time() ?>"></script>
</body>
</html>