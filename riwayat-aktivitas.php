<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/audit-log.php';

ensureAuditLogTable($pdo);

$logs = [];
$periode = strtolower(trim($_GET['periode'] ?? 'semua'));
if (!in_array($periode, ['semua', 'harian', 'mingguan', 'bulanan', 'tahunan'], true)) {
    $periode = 'semua';
}

try {
    $whereSql = '';
    $params = [];

    if ($periode === 'harian') {
        $whereSql = "WHERE created_at >= :mulai AND created_at < :akhir";
        $params = [
            ':mulai' => date('Y-m-d 00:00:00'),
            ':akhir' => date('Y-m-d 23:59:59'),
        ];
    } elseif ($periode === 'mingguan') {
        $hariKe = (int) date('N');
        $mulaiMinggu = date('Y-m-d 00:00:00', strtotime('-' . ($hariKe - 1) . ' days'));
        $akhirMinggu = date('Y-m-d 23:59:59', strtotime('+ ' . (7 - $hariKe) . ' days'));
        $whereSql = "WHERE created_at >= :mulai AND created_at <= :akhir";
        $params = [':mulai' => $mulaiMinggu, ':akhir' => $akhirMinggu];
    } elseif ($periode === 'bulanan') {
        $whereSql = "WHERE created_at >= :mulai AND created_at <= :akhir";
        $params = [
            ':mulai' => date('Y-m-01 00:00:00'),
            ':akhir' => date('Y-m-t 23:59:59'),
        ];
    } elseif ($periode === 'tahunan') {
        $whereSql = "WHERE created_at >= :mulai AND created_at <= :akhir";
        $params = [
            ':mulai' => date('Y-01-01 00:00:00'),
            ':akhir' => date('Y-12-31 23:59:59'),
        ];
    }

    $sql = "
        SELECT
            id_log,
            nama_admin,
            jenis_aksi,
            judul,
            deskripsi,
            nip_pegawai,
            nama_pegawai,
            detail_data,
            created_at
        FROM tb_riwayat_aktivitas
        $whereSql
        ORDER BY created_at DESC, id_log DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal mengambil riwayat aktivitas: ' . $e->getMessage());
    $logs = [];
}

// Kelompokkan log berdasarkan tanggal: Hari Ini, Kemarin, atau Tanggal Lengkap
$bulan_id = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

$today_str     = date('Y-m-d');
$yesterday_str = date('Y-m-d', strtotime('-1 day'));
$grouped_logs  = [];

foreach ($logs as $row) {
    $ts       = strtotime($row['created_at']);
    $date_key = date('Y-m-d', $ts);

    if ($date_key === $today_str) {
        $group_label = 'Hari Ini';
    } elseif ($date_key === $yesterday_str) {
        $group_label = 'Kemarin';
    } else {
        $tgl_num     = (int) date('j', $ts);
        $bln_num     = (int) date('n', $ts);
        $thn_num     = date('Y', $ts);
        $group_label = $tgl_num . ' ' . ($bulan_id[$bln_num] ?? '') . ' ' . $thn_num;
    }

    $row['jam_menit'] = date('H:i', $ts);
    $row['waktu_lengkap'] = (int) date('j', $ts) . ' ' . ($bulan_id[(int) date('n', $ts)] ?? '') . ' ' . date('Y, H:i', $ts) . ' WIB';
    $grouped_logs[$group_label][] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>DISHUB Kota Bogor - Riwayat Aktivitas</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
    rel="stylesheet"
  />
  <link rel="stylesheet" href="assets/css/riwayat-aktivitas.css?v=<?= time() ?>" />
  <link rel="icon" type="image/png" href="assets/img/banner-dishub.png" />
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
  <!-- Top Navbar & Sidebar -->
  <?php include __DIR__ . '/header.php'; ?>

  <main class="main-content">
    <div class="page-header">
      <h2 class="page-title">Riwayat Aktivitas</h2>
    </div>

    <div class="activity-period-filter" aria-label="Filter periode riwayat aktivitas">
      <?php
        $periodeOptions = [
          'semua' => 'Semua',
          'harian' => 'Harian',
          'mingguan' => 'Mingguan',
          'bulanan' => 'Bulanan',
          'tahunan' => 'Tahunan',
        ];
      ?>
      <?php foreach ($periodeOptions as $nilai => $label): ?>
        <a
          href="riwayat-aktivitas.php?periode=<?= htmlspecialchars($nilai) ?>"
          class="activity-period-btn <?= $periode === $nilai ? 'is-active' : '' ?>"
          <?= $periode === $nilai ? 'aria-current="page"' : '' ?>
        >
          <?= htmlspecialchars($label) ?>
        </a>
      <?php endforeach; ?>
      <span class="activity-period-count"><?= count($logs) ?> Aktivitas</span>
    </div>

    <?php if (empty($grouped_logs)): ?>
      <div class="empty-log-box">
        <p class="empty-log-title">Belum Ada Riwayat Aktivitas</p>
        <p class="empty-log-desc">
          Tidak ada aktivitas untuk periode <?= htmlspecialchars($periodeOptions[$periode] ?? 'Semua') ?>.
        </p>
      </div>
    <?php else: ?>
      <div class="timeline-wrapper" id="activityTimeline">
        <?php $is_first_item = true; ?>
        <?php foreach ($grouped_logs as $group_label => $items): ?>
          <div class="timeline-group">
            <div class="timeline-group-row">
              <div class="timeline-time-col"></div>
              <div class="timeline-axis-col"></div>
              <h3 class="timeline-group-title"><?= htmlspecialchars($group_label) ?></h3>
            </div>

            <?php foreach ($items as $item): ?>
              <?php
                $is_active = $is_first_item;
                $is_first_item = false;
                $nip_display = !empty($item['nip_pegawai']) ? ' (<em>' . htmlspecialchars($item['nip_pegawai']) . '</em>)' : '';
              ?>
              <div
                class="timeline-item <?= $is_active ? 'is-active' : '' ?>"
                data-judul="<?= htmlspecialchars($item['judul']) ?>"
                data-deskripsi="<?= htmlspecialchars($item['deskripsi']) ?>"
                data-admin="<?= htmlspecialchars($item['nama_admin']) ?>"
                data-aksi="<?= htmlspecialchars($item['jenis_aksi']) ?>"
                data-nip="<?= htmlspecialchars($item['nip_pegawai'] ?? '-') ?>"
                data-nama="<?= htmlspecialchars($item['nama_pegawai'] ?? '-') ?>"
                data-waktu="<?= htmlspecialchars($item['waktu_lengkap']) ?>"
                data-detail="<?= htmlspecialchars($item['detail_data'] ?? '{}') ?>"
              >
                <div class="timeline-time-col">
                  <span class="timeline-time"><?= htmlspecialchars($item['jam_menit']) ?></span>
                </div>

                <div class="timeline-axis-col">
                  <span class="timeline-dot"></span>
                </div>

                <div class="timeline-card" role="button" tabindex="0">
                  <div class="timeline-card-info">
                    <div class="timeline-card-title"><?= htmlspecialchars($item['judul']) ?></div>
                    <div class="timeline-card-desc">
                      <?= htmlspecialchars($item['deskripsi']) ?><?= $nip_display ?>
                    </div>
                  </div>
                  <button type="button" class="timeline-detail-btn">Detail</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
      }

      const items = document.querySelectorAll('.timeline-item');

      function openDetailModal(item) {
        items.forEach((el) => el.classList.remove('is-active'));
        item.classList.add('is-active');

        const judul = item.dataset.judul || 'Detail Aktivitas';
        const deskripsi = item.dataset.deskripsi || '-';
        const admin = item.dataset.admin || 'Admin';
        const aksi = item.dataset.aksi || '-';
        const nama = item.dataset.nama || '-';
        const nip = item.dataset.nip || '-';
        const waktu = item.dataset.waktu || '-';

        let detailRowsHtml = '';
        try {
          const parsed = JSON.parse(item.dataset.detail || '{}');
          if (parsed && typeof parsed === 'object') {
            Object.entries(parsed).forEach(([key, val]) => {
              if (val !== null && val !== '') {
                detailRowsHtml += `
                  <div class="log-modal-row">
                    <span>${escapeHtml(key)}</span>
                    <span>${escapeHtml(String(val))}</span>
                  </div>
                `;
              }
            });
          }
        } catch (e) {}

        if (typeof Swal === 'undefined') {
          alert(`${judul}\n${deskripsi}\nWaktu: ${waktu}\nOleh: ${admin}`);
          return;
        }

        Swal.fire({
          html: `
            <div class="log-modal-badge">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
              </svg>
            </div>
            <h3 class="log-modal-title">${escapeHtml(judul)}</h3>
            <p class="log-modal-desc">${escapeHtml(deskripsi)}</p>

            <div class="log-modal-box">
              <div class="log-modal-row">
                <span>Waktu Aktivitas</span>
                <span>${escapeHtml(waktu)}</span>
              </div>
              <div class="log-modal-row">
                <span>Dilakukan Oleh</span>
                <span>${escapeHtml(admin)}</span>
              </div>
              <div class="log-modal-row">
                <span>Kategori</span>
                <span>${escapeHtml(aksi)}</span>
              </div>
              <div class="log-modal-row">
                <span>Pegawai Terkait</span>
                <span>${escapeHtml(nama)}</span>
              </div>
              <div class="log-modal-row">
                <span>NIP</span>
                <span>${escapeHtml(nip)}</span>
              </div>
              ${detailRowsHtml}
            </div>
          `,
          confirmButtonText: 'Tutup',
          buttonsStyling: false,
          customClass: {
            popup: 'log-modal-popup',
            confirmButton: 'log-modal-btn'
          }
        });
      }

      items.forEach((item) => {
        const card = item.querySelector('.timeline-card');
        if (card) {
          card.addEventListener('click', () => openDetailModal(item));
          card.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              openDetailModal(item);
            }
          });
        }
      });

      // Filter pencarian dari search bar atas (header.php)
      const searchInput = document.getElementById('searchInput');
      if (searchInput) {
        searchInput.addEventListener('input', () => {
          const kw = searchInput.value.trim().toLowerCase();
          document.querySelectorAll('.timeline-group').forEach((group) => {
            let visibleCount = 0;
            group.querySelectorAll('.timeline-item').forEach((item) => {
              const match = item.textContent.toLowerCase().includes(kw);
              item.style.display = match ? '' : 'none';
              if (match) visibleCount++;
            });
            group.style.display = visibleCount > 0 ? '' : 'none';
          });
        });
      }
    });
  </script>
</body>
</html>