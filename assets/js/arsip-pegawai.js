document.addEventListener('DOMContentLoaded', () => {
  const tableBody = document.getElementById('arsipTableBody');
  const searchInput =
    document.getElementById('searchInput') ||
    document.getElementById('globalSearchInput');
  const searchBtn = document.getElementById('searchBtn');
  const dataRows = document.querySelectorAll('#arsipTableBody tr.data-row');
  const emptyRows = document.querySelectorAll('#arsipTableBody tr.empty-row');

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }

  // ==========================================
  // 1. KONFIRMASI PULIHKAN & HAPUS PERMANEN
  // ==========================================
  function konfirmasiPulihkanPegawai(btn) {
    const formRestore = document.getElementById('formPulihkanPegawai');
    const inputTarget = document.getElementById('restoreTargetInput');
    if (!formRestore || !inputTarget) return;

    const targetId = btn.getAttribute('data-target') || '';
    const nip = btn.getAttribute('data-nip') || '-';
    const nama = btn.getAttribute('data-nama') || 'Pegawai';

    if (typeof Swal === 'undefined') {
      if (confirm(`Pulihkan data ${nama} (${nip}) ke daftar pegawai aktif?`)) {
        inputTarget.value = targetId;
        formRestore.submit();
      }
      return;
    }

    Swal.fire({
      html: `
        <div class="dishub-del-badge is-success">
          <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="1 4 1 10 7 10"></polyline>
            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
          </svg>
        </div>
        <h3 class="dishub-del-title">Pulihkan Data Pegawai?</h3>
        <p class="dishub-del-desc">Data pegawai ini akan dikembalikan ke daftar pegawai aktif.</p>
        <div class="dishub-del-meta">
          <div class="dishub-del-row"><span>Nama Pegawai</span><span>${escapeHtml(nama)}</span></div>
          <div class="dishub-del-row"><span>NIP</span><span>${escapeHtml(nip)}</span></div>
        </div>
      `,
      showCancelButton: true,
      reverseButtons: true,
      buttonsStyling: false,
      confirmButtonText: 'Ya, Pulihkan',
      cancelButtonText: 'Batal',
      customClass: {
        popup: 'dishub-del-popup',
        confirmButton: 'dishub-del-btn-primary',
        cancelButton: 'dishub-del-btn-cancel'
      }
    }).then((result) => {
      if (result.isConfirmed) {
        inputTarget.value = targetId;
        formRestore.submit();
      }
    });
  }

  function konfirmasiHapusPermanen(btn) {
    const formDelete = document.getElementById('formHardDelete');
    const inputTarget = document.getElementById('deleteTargetInput');
    if (!formDelete || !inputTarget) return;

    const targetId = btn.getAttribute('data-target') || '';
    const nip = btn.getAttribute('data-nip') || '-';
    const nama = btn.getAttribute('data-nama') || 'Pegawai';

    if (typeof Swal === 'undefined') {
      if (confirm(`Hapus permanen data ${nama} (${nip}) dari arsip?`)) {
        inputTarget.value = targetId;
        formDelete.submit();
      }
      return;
    }

    Swal.fire({
      html: `
        <div class="dishub-del-badge is-danger">
          <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
          </svg>
        </div>
        <h3 class="dishub-del-title">Hapus Permanen dari Arsip?</h3>
        <p class="dishub-del-desc">Data akan dihapus selamanya dari database dan tidak bisa dipulihkan lagi.</p>
        <div class="dishub-del-meta">
          <div class="dishub-del-row"><span>Nama Pegawai</span><span>${escapeHtml(nama)}</span></div>
          <div class="dishub-del-row"><span>NIP</span><span>${escapeHtml(nip)}</span></div>
        </div>
      `,
      showCancelButton: true,
      reverseButtons: true,
      buttonsStyling: false,
      confirmButtonText: 'Ya, Hapus Permanen',
      cancelButtonText: 'Batal',
      customClass: {
        popup: 'dishub-del-popup',
        confirmButton: 'dishub-del-btn-danger',
        cancelButton: 'dishub-del-btn-cancel'
      }
    }).then((result) => {
      if (result.isConfirmed) {
        inputTarget.value = targetId;
        formDelete.submit();
      }
    });
  }

  if (tableBody) {
    tableBody.addEventListener('click', (e) => {
      const restoreBtn = e.target.closest('.btn-restore-row');
      if (restoreBtn) {
        konfirmasiPulihkanPegawai(restoreBtn);
        return;
      }

      const deleteBtn = e.target.closest('.btn-delete-row');
      if (deleteBtn) {
        konfirmasiHapusPermanen(deleteBtn);
      }
    });
  }

  // ==========================================
  // 2. PENCARIAN DENGAN AWALAN (PREFIX)
  // ==========================================
  const columnMap = {
    nip: 1,
    nik: 2,
    nama: 3,
    jk: 4,
    telepon: 5,
    unit: 6,
    jabatan: 7,
    pangkat: 8,
    golongan: 8,
    status: 9,
    masuk: 10,
    alasan: 11
  };

  function filterArsip() {
    if (!searchInput) return;

    const rawKeyword = searchInput.value
      .trim()
      .replace(/^["']|["']$/g, '')
      .toLowerCase();

    if (!rawKeyword) {
      dataRows.forEach((row) => (row.style.display = ''));
      emptyRows.forEach((row) => (row.style.display = ''));
      return;
    }

    emptyRows.forEach((row) => (row.style.display = 'none'));

    const colonIndex = rawKeyword.indexOf(':');
    let targetCol = null;
    let keyword = rawKeyword;

    if (colonIndex > 0) {
      const prefix = rawKeyword.slice(0, colonIndex).trim();
      const value = rawKeyword.slice(colonIndex + 1).trim();

      if (Object.prototype.hasOwnProperty.call(columnMap, prefix)) {
        targetCol = columnMap[prefix];
        keyword = value;
      }
    }

    dataRows.forEach((row) => {
      const cells = row.querySelectorAll('td');
      if (!cells.length) return;

      if (targetCol !== null) {
        if (!keyword) {
          row.style.display = '';
          return;
        }
        const cellText = (cells[targetCol]?.textContent || '').toLowerCase();
        row.style.display = cellText.includes(keyword) ? '' : 'none';
        return;
      }

      const nip = (cells[1]?.textContent || '').toLowerCase();
      const nik = (cells[2]?.textContent || '').toLowerCase();
      const nama = (cells[3]?.textContent || '').toLowerCase();
      const unit = (cells[6]?.textContent || '').toLowerCase();
      const alasan = (cells[11]?.textContent || '').toLowerCase();

      const match =
        nama.includes(keyword) ||
        nip.includes(keyword) ||
        nik.includes(keyword) ||
        unit.includes(keyword) ||
        alasan.includes(keyword);

      row.style.display = match ? '' : 'none';
    });
  }

  if (searchInput) {
    const params = new URLSearchParams(window.location.search);
    const qParam = params.get('q');
    if (qParam) {
      searchInput.value = qParam;
      filterArsip();
    }
    searchInput.addEventListener('input', filterArsip);
  }

  if (searchBtn) {
    searchBtn.addEventListener('click', (e) => {
      e.preventDefault();
      filterArsip();
    });
  }

  // ==========================================
  // 3. NOTIFIKASI FLASH MESSAGE
  // ==========================================
  const { flashType, flashTitle, flashMessage, flashNama, flashNip } = document.body.dataset;
  if (flashType && typeof Swal !== 'undefined') {
    const ok = flashType === 'success';
    Swal.fire({
      html: `
        <div class="dishub-del-badge ${ok ? 'is-success' : 'is-danger'}">
          ${ok
            ? '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>'
            : '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>'}
        </div>
        <h3 class="dishub-del-title">${escapeHtml(flashTitle || (ok ? 'Berhasil' : 'Gagal'))}</h3>
        <p class="dishub-del-desc">${escapeHtml(flashMessage)}</p>
        ${ok && flashNama ? `
          <div class="dishub-del-meta">
            <div class="dishub-del-row"><span>Nama Pegawai</span><span>${escapeHtml(flashNama)}</span></div>
            <div class="dishub-del-row"><span>NIP</span><span>${escapeHtml(flashNip || '-')}</span></div>
          </div>` : ''}
      `,
      buttonsStyling: false,
      confirmButtonText: 'Selesai',
      customClass: {
        popup: 'dishub-del-popup',
        confirmButton: 'dishub-del-btn-primary'
      }
    });
  }
});