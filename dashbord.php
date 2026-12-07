<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';

$nama_admin = $_SESSION['nama'] ?? 'Admin Dishub';
$role_admin = $_SESSION['role'] ?? 'Administrator';

function getDashboardTableColumns(PDO $pdo, string $table): array
{
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table`");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        return [];
    }
}

$pegawai_list = [];
try {
    $pegCols  = getDashboardTableColumns($pdo, 'tb_pegawai');
    $unitCols = getDashboardTableColumns($pdo, 'tb_unit_kerja');
    $pangCols = getDashboardTableColumns($pdo, 'tb_pangkat');

    $selectParts = ['p.nip'];
    $joins = [];

    // Relasi Unit Kerja / Bidang
    $pegUnitFk = in_array('id_unit', $pegCols, true)
        ? 'id_unit'
        : (in_array('id_unit_kerja', $pegCols, true) ? 'id_unit_kerja' : null);
    $unitPk = in_array('id_unit', $unitCols, true)
        ? 'id_unit'
        : (in_array('id_unit_kerja', $unitCols, true) ? 'id_unit_kerja' : null);

    $bidangCol = null;
    foreach (['nama_bidang', 'bidang', 'nama_unit_kerja', 'nama_unit', 'unit_kerja', 'nama_subag_seksi_uptd'] as $candidate) {
        if (in_array($candidate, $unitCols, true)) {
            $bidangCol = $candidate;
            break;
        }
    }

    if ($pegUnitFk && $unitPk && $bidangCol) {
        $joins[] = "LEFT JOIN tb_unit_kerja u ON p.$pegUnitFk = u.$unitPk";
        $selectParts[] = "u.$bidangCol AS unit_kerja";
    } else {
        $selectParts[] = "NULL AS unit_kerja";
    }

    // Relasi Pangkat / Golongan
    if (in_array('id_pangkat', $pegCols, true) && in_array('id_pangkat', $pangCols, true)) {
        $joins[] = 'LEFT JOIN tb_pangkat pg ON p.id_pangkat = pg.id_pangkat';
        $selectParts[] = in_array('golongan', $pangCols, true) ? 'pg.golongan' : 'NULL AS golongan';
    } else {
        $selectParts[] = 'NULL AS golongan';
    }

    $whereActive = in_array('is_arsip', $pegCols, true)
        ? "WHERE COALESCE(p.is_arsip, 0) = 0"
        : '';

    $sql = "SELECT " . implode(', ', $selectParts) . "
            FROM tb_pegawai p
            " . implode("\n", $joins) . "
            " . $whereActive;

    $stmt = $pdo->query($sql);
    $pegawai_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Gagal mengambil data pegawai: ' . $e->getMessage());
    $pegawai_list = [];
}

$total_pegawai = count($pegawai_list);

// 1. Agregasi Data Unit Kerja
$unit_counts = [];

// 2. Agregasi Data Pangkat/Golongan (Urutan standar I/A - IV/E)
$standar_golongan = [
    'I/A', 'I/B', 'I/C', 'I/D',
    'II/A', 'II/B', 'II/C', 'II/D',
    'III/A', 'III/B', 'III/C', 'III/D',
    'IV/A', 'IV/B', 'IV/C', 'IV/D', 'IV/E'
];
$golongan_counts = array_fill_keys($standar_golongan, 0);

foreach ($pegawai_list as $pegawai) {
    // Hitung Unit Kerja
    $unit = trim((string) ($pegawai['unit_kerja'] ?? ''));
    if ($unit === '') {
        $unit = 'Lainnya';
    }
    $unit_counts[$unit] = ($unit_counts[$unit] ?? 0) + 1;

    // Hitung Golongan
    $gol = strtoupper(trim((string) ($pegawai['golongan'] ?? '')));
    if ($gol !== '') {
        // Normalisasi format seperti "IVE" menjadi "IV/E" jika tanpa garis miring
        if (!str_contains($gol, '/') && preg_match('/^(I{1,3}|IV)([A-E])$/', $gol, $m)) {
            $gol = $m[1] . '/' . $m[2];
        }
        if (array_key_exists($gol, $golongan_counts)) {
            $golongan_counts[$gol]++;
        }
    }
}

$chart_payload = [
    'unit_kerja' => [
        'labels' => array_keys($unit_counts),
        'values' => array_values($unit_counts),
    ],
    'pangkat' => [
        'labels' => array_keys($golongan_counts),
        'values' => array_values($golongan_counts),
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>DISHUB Kota Bogor - Halaman Utama</title>

  <!-- Font & Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="icon" type="image/png" href="assets/img/banner-dishub.png">

  <!-- CSS Eksternal -->
  <link rel="stylesheet" href="assets/css/dashbord.css?v=<?= time() ?>">

  <!-- Sembunyikan kotak pencarian navbar khusus di dashboard -->
  <style>
    form:has(input[placeholder*="Cari Pegawai"]),
    div:has(> input[placeholder*="Cari Pegawai"]) {
      display: none !important;
    }
  </style>

  <!-- Library Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

  <!-- Top Navigation Bar & Sidebar -->
  <?php require __DIR__ . '/header.php'; ?>

  <!-- Main Content Container -->
  <main class="dashboard-container">

    <!-- Page Title Header -->
    <div class="page-header">
      <h1>Halaman Utama</h1>
      <p>Ringkasan Grafik Pegawai</p>
    </div>

    <!-- Dashboard Grid -->
    <div class="dashboard-grid">

      <!-- Kolom Kiri: Total Pegawai & Unit Kerja -->
      <div class="left-column">

        <!-- Card 1: Total Pegawai -->
        <div class="card card-total">
          <div class="card-header">
            <h3>Total Pegawai</h3>
            <i class="fa-solid fa-user-group card-icon"></i>
          </div>
          <div class="total-stat-row">
            <span class="stat-number"><?= number_format($total_pegawai, 0, ',', '.') ?></span>
            <span class="stat-unit">Pegawai</span>
          </div>
        </div>

        <!-- Card 2: Unit Kerja (Bar Chart) -->
        <div class="card card-unit">
          <div class="card-header">
            <h3>Unit Kerja</h3>
            <i class="fa-solid fa-sitemap card-icon"></i>
          </div>
          <div class="unit-chart-wrapper">
            <canvas id="unitKerjaBarChart"></canvas>
          </div>
        </div>

      </div>

      <!-- Kolom Kanan: Pangkat/Golongan (Area Line Chart) -->
      <div class="right-column">
        <div class="card card-pangkat">
          <div class="card-header">
            <h3>Pangkat/Golongan</h3>
          </div>
          <div class="pangkat-chart-wrapper">
            <canvas id="pangkatLineChart"></canvas>
          </div>
        </div>
      </div>

    </div>
  </main>

  <!-- Data Grafik dari PHP ke JS -->
  <script type="application/json" id="dashboardChartData"><?= json_encode($chart_payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>

  <!-- JavaScript Eksternal -->
  <script src="assets/js/dashbord.js?v=<?= time() ?>"></script>

</body>
</html>