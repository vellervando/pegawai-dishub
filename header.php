<?php
$current_page = basename($_SERVER['PHP_SELF']);

$nama_user    = $_SESSION['nama'] ?? $_SESSION['nama_pegawai'] ?? 'Admin Dishub';
$jabatan_user = $_SESSION['role'] ?? $_SESSION['jabatan'] ?? 'Administrator';
?>

<!-- SweetAlert2 untuk Notifikasi Logout di Semua Halaman -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
  @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&display=swap');

  .dishub-header-wrapper * {
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
  }

  

  /* ================= NAVBAR UTAMA ================= */
  .dishub-navbar {
    background-color: #0F223D;
    height: 76px;
    padding: 0 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    color: #FFFFFF;
    width: 100%;
    position: sticky;
    top: 0;
    z-index: 900;
  }

  .dishub-navbar-left {
    display: flex;
    align-items: center;
    gap: 22px;
    flex-shrink: 0;
  }

  .dishub-hamburger-btn {
    background: transparent;
    border: none;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    width: 24px;
    height: 18px;
    padding: 0;
  }

  .dishub-hamburger-btn span {
    display: block;
    width: 100%;
    height: 2.8px;
    background-color: #FFFFFF;
    border-radius: 2px;
    transition: opacity 0.2s ease;
  }

  .dishub-hamburger-btn:hover span {
    opacity: 0.8;
  }

  .dishub-brand {
    display: flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    color: inherit;
  }

  .dishub-brand-logo {
    width: 46px;
    height: 46px;
    object-fit: contain;
    display: block;
    flex-shrink: 0;
  }

  .dishub-brand-text h1 {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    line-height: 1.2;
    color: #FFFFFF;
  }

  .dishub-brand-text p {
    margin: 0;
    font-size: 13px;
    font-weight: 400;
    line-height: 1.3;
    color: #E2E8F0;
  }

  /* Search Bar */
  .dishub-navbar-center {
    flex: 1;
    display: flex;
    justify-content: center;
    padding: 0 16px;
  }

  .dishub-search-box {
    display: flex;
    align-items: center;
    background-color: #FFFFFF;
    border-radius: 999px;
    width: 100%;
    max-width: 400px;
    height: 44px;
    padding: 0 18px 0 22px;
  }

  .dishub-search-box input {
    border: none;
    outline: none;
    background: transparent;
    width: 100%;
    font-size: 13.5px;
    color: #1E293B;
  }

  .dishub-search-box input::placeholder {
    color: #9CA3AF;
  }

  .dishub-search-box button {
    background: transparent;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    padding-left: 10px;
    flex-shrink: 0;
  }

  /* Bagian Kanan */
  .dishub-navbar-right {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-shrink: 0;
  }

  .dishub-btn-create {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background-color: #F5B800;
    color: #0F223D;
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 700;
    padding: 10px 18px;
    border-radius: 999px;
    white-space: nowrap;
    transition: background-color 0.2s ease, transform 0.1s ease;
  }

  .dishub-btn-create:hover {
    background-color: #FFD038;
  }

  .dishub-btn-create:active {
    transform: scale(0.97);
  }

  .dishub-user-profile {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .dishub-user-avatar {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  .dishub-user-info {
    display: flex;
    flex-direction: column;
  }

  .dishub-user-name {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.2;
    color: #FFFFFF;
  }

  .dishub-user-role {
    font-size: 13px;
    font-weight: 400;
    line-height: 1.3;
    color: #E2E8F0;
  }

  /* ================= SIDEBAR DRAWER ================= */
  .dishub-sidebar {
    position: fixed;
    top: 0;
    left: -270px;
    width: 270px;
    height: 100vh;
    background-color: #0A182B;
    color: #FFFFFF;
    z-index: 1000;
    transition: left 0.25s ease;
    padding: 22px 20px;
    box-shadow: 4px 0 16px rgba(0, 0, 0, 0.25);
  }

  .dishub-sidebar.open {
    left: 0;
  }

  .dishub-sidebar-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 15px;
    font-weight: 600;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.15);
    margin-bottom: 16px;
  }

  .dishub-sidebar-header button {
    background: none;
    border: none;
    color: #FFFFFF;
    font-size: 26px;
    line-height: 1;
    cursor: pointer;
  }

  .dishub-sidebar-menu {
    list-style: none;
    margin: 0;
    padding: 0;
  }

  .dishub-sidebar-menu li {
    margin-bottom: 6px;
  }

  .dishub-sidebar-menu a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 14px;
    color: #CBD5E1;
    text-decoration: none;
    border-radius: 8px;
    font-size: 14px;
    transition: background 0.2s, color 0.2s;
  }

  .dishub-sidebar-menu a:hover,
  .dishub-sidebar-menu a.active {
    background-color: rgba(255, 255, 255, 0.14);
    color: #FFFFFF;
    font-weight: 600;
  }

  .dishub-sidebar-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    z-index: 999;
  }

  .dishub-sidebar-overlay.show {
    display: block;
  }

  /* ================= MODAL LOGOUT MINIMALIS ================= */
  .swal2-container.swal2-backdrop-show {
    background: rgba(15, 23, 42, 0.5) !important;
  }

  .clean-logout-popup {
    font-family: 'Plus Jakarta Sans', sans-serif !important;
    border-radius: 16px !important;
    padding: 28px 24px 24px !important;
    width: 380px !important;
    max-width: 92vw !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.15) !important;
  }

  .clean-logout-popup .swal2-html-container {
    margin: 0 !important;
    padding: 0 !important;
    position: relative;
    z-index: 1;
  }

  .clean-logout-popup .swal2-actions {
    margin-top: 22px !important;
    width: 100%;
    display: grid !important;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    padding: 0 !important;
    position: relative;
    z-index: 10;
  }

  .logout-badge {
    width: 44px;
    height: 44px;
    margin: 0 auto 14px;
    border-radius: 12px;
    background-color: #fef2f2;
    color: #dc2626;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
  }

  .logout-title {
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 6px;
    letter-spacing: -0.01em;
  }

  .logout-desc {
    font-size: 13.5px;
    color: #64748b;
    line-height: 1.55;
    margin: 0;
  }

  .btn-logout-cancel {
    width: 100%;
    background-color: #f1f5f9 !important;
    color: #334155 !important;
    font-family: 'Plus Jakarta Sans', sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    padding: 11px 16px !important;
    border-radius: 10px !important;
    border: none !important;
    cursor: pointer !important;
    transition: background-color 0.15s ease;
  }

  .btn-logout-cancel:hover {
    background-color: #e2e8f0 !important;
  }

  .btn-logout-confirm {
    width: 100%;
    background-color: #dc2626 !important;
    color: #ffffff !important;
    font-family: 'Plus Jakarta Sans', sans-serif !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    padding: 11px 16px !important;
    border-radius: 10px !important;
    border: none !important;
    cursor: pointer !important;
    transition: background-color 0.15s ease;
  }

  .btn-logout-confirm:hover {
    background-color: #b91c1c !important;
  }

  /* ================= RESPONSIVE ================= */
  @media (max-width: 1100px) {
    .dishub-navbar {
      height: auto;
      padding: 14px 20px;
      flex-wrap: wrap;
    }

    .dishub-navbar-center {
      order: 3;
      flex: 1 1 100%;
      padding: 4px 0 0;
    }

    .dishub-search-box {
      max-width: 100%;
    }
  }
</style>

<div class="dishub-header-wrapper">
  <header class="dishub-navbar">
    <!-- Kiri: Hamburger + Logo + Judul -->
    <div class="dishub-navbar-left">
      <button type="button" class="dishub-hamburger-btn" id="dishubMenuToggle" aria-label="Buka Menu">
        <span></span>
        <span></span>
        <span></span>
      </button>

        <img src="assets/img/banner-dishub.png" alt="Logo DISHUB" class="dishub-brand-logo" />
        <div class="dishub-brand-text">
          <h1>DISHUB Kota Bogor</h1>
          <p>Database Pegawai</p>
        </div>
    </div>

    <!-- Tengah: Search Bar -->
    <div class="dishub-navbar-center">
      <div class="dishub-search-box">
        <input
          type="text"
          id="searchInput"
          placeholder="Cari Pegawai (Nama, NIP, NIK, Jabatan)"
          aria-label="Cari Pegawai"
        />
        <button type="button" id="searchBtn" aria-label="Cari">
          <svg
            viewBox="0 0 24 24"
            width="20"
            height="20"
            fill="none"
            stroke="#0F223D"
            stroke-width="2.3"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <circle cx="11" cy="11" r="7"></circle>
            <line x1="20" y1="20" x2="16.2" y2="16.2"></line>
          </svg>
        </button>
      </div>
    </div>

    <!-- Kanan: Profil Admin -->
    <div class="dishub-navbar-right">
      <div class="dishub-user-profile">
        <div class="dishub-user-avatar" aria-hidden="true">
          <svg viewBox="0 0 40 40" width="42" height="42">
            <circle cx="20" cy="20" r="20" fill="#FFFFFF" />
            <circle cx="20" cy="15.5" r="6" fill="#0F223D" />
            <path d="M9.5 33.5 C9.5 26.8, 30.5 26.8, 30.5 33.5" fill="#0F223D" />
          </svg>
        </div>
        <div class="dishub-user-info">
          <span class="dishub-user-name"><?= htmlspecialchars($nama_user); ?></span>
          <span class="dishub-user-role"><?= htmlspecialchars($jabatan_user); ?></span>
        </div>
      </div>
    </div>
  </header>

  <!-- Sidebar Drawer -->
  <aside class="dishub-sidebar" id="dishubSidebar">
    <div class="dishub-sidebar-header">
      <span>Menu Navigasi</span>
      <button type="button" id="dishubCloseSidebar" aria-label="Tutup Menu">&times;</button>
    </div>
    <ul class="dishub-sidebar-menu">
      <li>
        <a href="dashbord.php" class="<?= $current_page === 'dashbord.php' ? 'active' : ''; ?>">
          Dashbord
        </a>
      </li>
      <li>
        <a href="data-pegawai.php" class="<?= in_array($current_page, ['data-pegawai.php', 'tambah-pegawai.php', 'edit-pegawai.php'], true) ? 'active' : ''; ?>">
          Data Pegawai
        </a>
      </li>
      <li>
        <a href="riwayat-aktivitas.php" class="<?= $current_page === 'riwayat-aktivitas.php' ? 'active' : ''; ?>">
          Riwayat Aktivitas
        </a>
      </li>
      <li>
        <a href="logout.php" id="dishubBtnLogout">
          Keluar
        </a>
      </li>
    </ul>
  </aside>
  <div class="dishub-sidebar-overlay" id="dishubSidebarOverlay"></div>
</div>

<script>
  // Paksa validasi ulang ke server jika halaman dibuka lewat tombol Back browser (bfcache)
  window.addEventListener("pageshow", function (event) {
    const navEntries = performance.getEntriesByType("navigation");
    const isBackForward =
      event.persisted ||
      (navEntries.length > 0 && navEntries[0].type === "back_forward");

    if (isBackForward) {
      document.body.style.display = "none";
      window.location.replace(window.location.href);
    }
  });

  document.addEventListener("DOMContentLoaded", () => {
    const menuToggle = document.getElementById("dishubMenuToggle");
    const closeSidebar = document.getElementById("dishubCloseSidebar");
    const sidebar = document.getElementById("dishubSidebar");
    const overlay = document.getElementById("dishubSidebarOverlay");
    const btnLogout = document.getElementById("dishubBtnLogout");

    function toggleDishubSidebar(isOpen) {
      if (!sidebar || !overlay) return;
      sidebar.classList.toggle("open", isOpen);
      overlay.classList.toggle("show", isOpen);
    }

    if (menuToggle) menuToggle.addEventListener("click", () => toggleDishubSidebar(true));
    if (closeSidebar) closeSidebar.addEventListener("click", () => toggleDishubSidebar(false));
    if (overlay) overlay.addEventListener("click", () => toggleDishubSidebar(false));

    // Konfirmasi Logout (SweetAlert2)
    if (btnLogout) {
      btnLogout.addEventListener("click", (e) => {
        e.preventDefault();
        const logoutUrl = btnLogout.getAttribute("href") || "logout.php";

        toggleDishubSidebar(false);

        Swal.fire({
          html: `
            <div class="logout-badge">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
              </svg>
            </div>
            <h3 class="logout-title">Konfirmasi Keluar</h3>
            <p class="logout-desc">Apakah Anda yakin ingin keluar dari sesi Administrator?</p>
          `,
          showCancelButton: true,
          confirmButtonText: "Ya, Keluar",
          cancelButtonText: "Batal",
          reverseButtons: true,
          buttonsStyling: false,
          customClass: {
            popup: "clean-logout-popup",
            confirmButton: "btn-logout-confirm",
            cancelButton: "btn-logout-cancel"
          }
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.replace(logoutUrl);
          }
        });
      });
    }
  });
</script>