document.addEventListener('DOMContentLoaded', () => {
  const tableBody = document.getElementById('pegawaiTableBody');
  const searchInput =
    document.getElementById('searchInput') ||
    document.getElementById('globalSearchInput');
  const searchBtn = document.getElementById('searchBtn');
  const dataRows = document.querySelectorAll('#pegawaiTableBody tr.data-row');
  const emptyRows = document.querySelectorAll('#pegawaiTableBody tr.empty-row');

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str || '';
    return div.innerHTML;
  }

  // ==========================================
  // 1. KONFIRMASI ARSIPKAN & HAPUS PEGAWAI
  // ==========================================
  function konfirmasiArsipPegawai(btn) {
    const formArsip = document.getElementById('formArsipPegawai');
    const inputTarget = document.getElementById('arsipTargetInput');
    const inputAlasan = document.getElementById('arsipAlasanInput');
    if (!formArsip || !inputTarget || !inputAlasan) return;

    const targetId = btn.getAttribute('data-target') || '';
    const nip = btn.getAttribute('data-nip') || '-';
    const nama = btn.getAttribute('data-nama') || 'Pegawai';

    if (typeof Swal === 'undefined') {
      const alasanManual = prompt(
        `Masukkan keterangan arsip untuk ${nama} (${nip}):`
      );
      if (alasanManual !== null) {
        inputTarget.value = targetId;
        inputAlasan.value = alasanManual.trim();
        if (!inputAlasan.value) return;
        formArsip.submit();
      }
      return;
    }

    Swal.fire({
      html: `
        <div class="dishub-del-badge is-success">
          <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="21 8 21 21 3 21 3 8"></polyline>
            <rect x="1" y="3" width="22" height="5"></rect>
            <line x1="10" y1="12" x2="14" y2="12"></line>
          </svg>
        </div>
        <h3 class="dishub-del-title">Arsipkan Data Pegawai?</h3>
        <p class="dishub-del-desc">Data pegawai akan dipindahkan ke halaman Arsip Pegawai dan tetap bisa dipulihkan kapan saja.</p>
        <div class="dishub-del-meta">
          <div class="dishub-del-row">
            <span>Nama Pegawai</span>
            <span>${escapeHtml(nama)}</span>
          </div>
          <div class="dishub-del-row">
            <span>NIP</span>
            <span>${escapeHtml(nip)}</span>
          </div>
        </div>
        <input
          type="text"
          id="swalAlasanArsip"
          class="arsip-select-alasan"
          maxlength="100"
          placeholder="Tuliskan keterangan arsip..."
          autocomplete="off"
        />
      `,
      didOpen: () => {
        document.getElementById('swalAlasanArsip')?.focus();
      },
      showCancelButton: true,
      reverseButtons: true,
      buttonsStyling: false,
      confirmButtonText: 'Pindahkan ke Arsip',
      cancelButtonText: 'Batal',
      customClass: {
        popup: 'dishub-del-popup',
        confirmButton: 'dishub-del-btn-primary',
        cancelButton: 'dishub-del-btn-cancel'
      },
      preConfirm: () => {
        const value =
          document.getElementById('swalAlasanArsip')?.value.trim() || '';
        if (!value) {
          Swal.showValidationMessage('Keterangan arsip wajib diisi.');
          return false;
        }
        return value;
      }
    }).then((result) => {
      if (result.isConfirmed) {
        inputTarget.value = targetId;
        inputAlasan.value = result.value || '';
        formArsip.submit();
      }
    });
  }

  function konfirmasiHapusPegawai(btn) {
    const formDelete = document.getElementById('formHardDelete');
    const inputTarget = document.getElementById('deleteTargetInput');
    if (!formDelete || !inputTarget) return;

    const targetId = btn.getAttribute('data-target') || '';
    const nip = btn.getAttribute('data-nip') || '-';
    const nama = btn.getAttribute('data-nama') || 'Pegawai';

    if (typeof Swal === 'undefined') {
      if (confirm(`Hapus permanen data ${nama} (NIP: ${nip})?`)) {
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
            <path d="M10 11v6"></path>
            <path d="M14 11v6"></path>
            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>
          </svg>
        </div>
        <h3 class="dishub-del-title">Hapus Data Permanen?</h3>
        <p class="dishub-del-desc">Data pegawai ini akan dihapus permanen dari database dan tidak dapat dipulihkan.</p>
        <div class="dishub-del-meta">
          <div class="dishub-del-row">
            <span>Nama Pegawai</span>
            <span>${escapeHtml(nama)}</span>
          </div>
          <div class="dishub-del-row">
            <span>NIP</span>
            <span>${escapeHtml(nip)}</span>
          </div>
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
      const archiveBtn = e.target.closest('.btn-archive-row');
      if (archiveBtn) {
        konfirmasiArsipPegawai(archiveBtn);
        return;
      }

      const deleteBtn = e.target.closest('.btn-delete-row');
      if (deleteBtn) {
        konfirmasiHapusPegawai(deleteBtn);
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
    tempat: 4,
    tgl_lahir: 5,
    jk: 6,
    alamat: 7,
    email: 8,
    telepon: 9,
    unit: 10,
    jabatan: 11,
    pangkat: 12,
    golongan: 12,
    status: 13,
    shift: 14,
    masuk: 15,
    keluar: 16,
    pensiun: 17,
    masa_kerja: 18
  };

  function filterRows() {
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
      const valueAfterColon = rawKeyword.slice(colonIndex + 1).trim();

      if (Object.prototype.hasOwnProperty.call(columnMap, prefix)) {
        targetCol = columnMap[prefix];
        keyword = valueAfterColon;
      }
    }

    dataRows.forEach((row) => {
      const cells = row.querySelectorAll('td');
      if (!cells.length) return;

      if (targetCol !== null && keyword === '') {
        row.style.display = '';
        return;
      }

      if (targetCol !== null) {
        let cellText = '';
        if (targetCol === 17) {
          cellText = (
            cells[17]?.querySelector('strong')?.textContent ||
            cells[17]?.textContent ||
            ''
          ).toLowerCase();
        } else {
          cellText = (cells[targetCol]?.textContent || '').toLowerCase();
        }

        row.style.display = cellText.includes(keyword) ? '' : 'none';
        return;
      }

      const nip = (cells[1]?.textContent || '').toLowerCase();
      const nik = (cells[2]?.textContent || '').toLowerCase();
      const nama = (cells[3]?.textContent || '').toLowerCase();
      const jabatan = (cells[11]?.textContent || '').toLowerCase();

      const isMatch =
        nama.includes(keyword) ||
        nip.includes(keyword) ||
        nik.includes(keyword) ||
        jabatan.includes(keyword);

      row.style.display = isMatch ? '' : 'none';
    });
  }

  if (searchInput) {
    const params = new URLSearchParams(window.location.search);
    const qParam = params.get('q');
    if (qParam) {
      searchInput.value = qParam;
      filterRows();
    }
    searchInput.addEventListener('input', filterRows);
  }

  if (searchBtn) {
    searchBtn.addEventListener('click', (e) => {
      e.preventDefault();
      filterRows();
    });
  }

  // ==========================================
  // 3. NOTIFIKASI FLASH MESSAGE
  // ==========================================
  const {
    flashType, flashMessage, flashNama, flashNip,
    editFlashType, editFlashMessage, editFlashNama, editFlashNip,
    arsipFlashType, arsipFlashTitle, arsipFlashMessage, arsipFlashNama, arsipFlashNip
  } = document.body.dataset;

  if (arsipFlashType && typeof Swal !== 'undefined') {
    const ok = arsipFlashType === 'success';
    Swal.fire({
      html: `
        <div class="dishub-del-badge ${ok ? 'is-success' : 'is-danger'}">
          ${ok
            ? '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>'
            : '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>'}
        </div>
        <h3 class="dishub-del-title">${escapeHtml(arsipFlashTitle || (ok ? 'Berhasil' : 'Gagal'))}</h3>
        <p class="dishub-del-desc">${escapeHtml(arsipFlashMessage)}</p>
        ${ok && arsipFlashNama ? `
          <div class="dishub-del-meta">
            <div class="dishub-del-row"><span>Nama Pegawai</span><span>${escapeHtml(arsipFlashNama)}</span></div>
            <div class="dishub-del-row"><span>NIP</span><span>${escapeHtml(arsipFlashNip || '-')}</span></div>
          </div>` : ''}
      `,
      showCancelButton: false,
      buttonsStyling: false,
      confirmButtonText: 'Selesai',
      customClass: {
        popup: 'dishub-del-popup',
        confirmButton: 'dishub-del-btn-primary'
      }
    });
  } else if (editFlashType && typeof Swal !== 'undefined') {
    const editSucceeded = editFlashType === 'success';
    Swal.fire({
      html: `
        <div class="dishub-del-badge ${editSucceeded ? 'is-success' : 'is-danger'}">
          ${editSucceeded
            ? '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>'
            : '<svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>'}
        </div>
        <h3 class="dishub-del-title">${editSucceeded ? 'Data Berhasil Diperbarui' : 'Gagal Memperbarui Data'}</h3>
        <p class="dishub-del-desc">${escapeHtml(editFlashMessage)}</p>
        ${editSucceeded ? `
          <div class="dishub-del-meta">
            <div class="dishub-del-row"><span>Nama Pegawai</span><span>${escapeHtml(editFlashNama || '-')}</span></div>
            <div class="dishub-del-row"><span>NIP</span><span>${escapeHtml(editFlashNip || '-')}</span></div>
          </div>` : ''}
      `,
      showCancelButton: false,
      buttonsStyling: false,
      confirmButtonText: 'Selesai',
      customClass: {
        popup: 'dishub-del-popup',
        confirmButton: 'dishub-del-btn-primary'
      }
    });
  } else if (flashType === 'success' && typeof Swal !== 'undefined') {
    Swal.fire({
      html: `
        <div class="dishub-del-badge is-success">
          <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
          </svg>
        </div>
        <h3 class="dishub-del-title">Data Berhasil Dihapus</h3>
        <p class="dishub-del-desc">${escapeHtml(flashMessage)}</p>
        <div class="dishub-del-meta">
          <div class="dishub-del-row">
            <span>Nama Pegawai</span>
            <span>${escapeHtml(flashNama || '-')}</span>
          </div>
          <div class="dishub-del-row">
            <span>NIP</span>
            <span>${escapeHtml(flashNip || '-')}</span>
          </div>
        </div>
      `,
      showCancelButton: false,
      buttonsStyling: false,
      confirmButtonText: 'Selesai',
      customClass: {
        popup: 'dishub-del-popup',
        confirmButton: 'dishub-del-btn-primary'
      }
    });
  } else if (flashType === 'error' && flashMessage && typeof Swal !== 'undefined') {
    Swal.fire({
      html: `
        <div class="dishub-del-badge is-danger">
          <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
        </div>
        <h3 class="dishub-del-title">Gagal Menghapus Data</h3>
        <p class="dishub-del-desc">${escapeHtml(flashMessage)}</p>
      `,
      showCancelButton: false,
      buttonsStyling: false,
      confirmButtonText: 'Tutup',
      customClass: {
        popup: 'dishub-del-popup',
        confirmButton: 'dishub-del-btn-primary'
      }
    });
  }
});