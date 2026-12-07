document.addEventListener('DOMContentLoaded', () => {
  // 1. Filter input khusus angka untuk NIP, NIK, dan Nomor Telepon
  ['nip', 'nik', 'no_telepon'].forEach((id) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('input', () => {
      el.value = el.value.replace(/\D/g, '');
    });
  });

  // 2. Hitung Otomatis Perkiraan Pensiun (Umur Maks. 58 Tahun) & Total Masa Kerja
  const tglLahirEl  = document.getElementById('tanggal_lahir');
  const tglMasukEl  = document.getElementById('tanggal_masuk');
  const tglKeluarEl = document.getElementById('tanggal_keluar');
  const pensiunEl   = document.getElementById('preview_pensiun');
  const masaKerjaEl = document.getElementById('preview_masa_kerja');

  const bulanId = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  function hitungSelisihTanggal(startDate, endDate) {
    if (endDate < startDate) {
      return { tahun: 0, bulan: 0, hari: 0 };
    }

    let tahun = endDate.getFullYear() - startDate.getFullYear();
    let bulan = endDate.getMonth() - startDate.getMonth();
    let hari  = endDate.getDate() - startDate.getDate();

    if (hari < 0) {
      bulan -= 1;
      const hariBulanSebelumnya = new Date(
        endDate.getFullYear(),
        endDate.getMonth(),
        0
      ).getDate();
      hari += hariBulanSebelumnya;
    }

    if (bulan < 0) {
      tahun -= 1;
      bulan += 12;
    }

    return { tahun, bulan, hari };
  }

  function updatePerkiraanPensiun() {
    if (!tglLahirEl || !pensiunEl) return;

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    if (tglLahirEl.value) {
      const [yl, ml, dl] = tglLahirEl.value.split('-').map(Number);
      const tglPensiun    = new Date(yl + 58, ml - 1, dl);
      const formatPensiun = `${tglPensiun.getDate()} ${bulanId[tglPensiun.getMonth()]} ${tglPensiun.getFullYear()}`;

      if (tglPensiun <= today) {
        pensiunEl.value = `Berakhir di ${formatPensiun} • Sudah Umur 58 Thn (Tersisa 0 Tahun 0 Bulan 0 Hari)`;
      } else {
        const sisa = hitungSelisihTanggal(today, tglPensiun);
        pensiunEl.value = `Berakhir di ${formatPensiun} • Tersisa ${sisa.tahun} Tahun ${sisa.bulan} Bulan ${sisa.hari} Hari lagi`;
      }
    } else {
      pensiunEl.value = 'Otomatis dari tanggal lahir';
    }
  }

  function updateMasaKerja() {
    if (!tglMasukEl || !masaKerjaEl) return;

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    if (tglMasukEl.value) {
      const [ym, mm, dm] = tglMasukEl.value.split('-').map(Number);
      const start = new Date(ym, mm - 1, dm);

      let end = today;
      let statusKet = 'Aktif';

      if (tglKeluarEl && tglKeluarEl.value) {
        const [yk, mk, dk] = tglKeluarEl.value.split('-').map(Number);
        end = new Date(yk, mk - 1, dk);
        statusKet = end > today ? 'Jadwal Berakhir' : 'Selesai Kerja';
      }

      if (end < start) {
        masaKerjaEl.value = 'Tanggal keluar lebih awal dari tanggal masuk';
      } else {
        const diff = hitungSelisihTanggal(start, end);
        masaKerjaEl.value = `${diff.tahun} Tahun ${diff.bulan} Bulan ${diff.hari} Hari - ${statusKet}`;
      }
    } else {
      masaKerjaEl.value = 'Otomatis dari tanggal masuk kerja';
    }
  }

  if (tglLahirEl) {
    tglLahirEl.addEventListener('change', updatePerkiraanPensiun);
    tglLahirEl.addEventListener('input', updatePerkiraanPensiun);
  }

  [tglMasukEl, tglKeluarEl].forEach((el) => {
    if (!el) return;
    el.addEventListener('change', updateMasaKerja);
    el.addEventListener('input', updateMasaKerja);
  });

  updatePerkiraanPensiun();
  updateMasaKerja();

  // 3. Fitur Tutup/Buka Google Maps Khusus Kolom Alamat (Cakupan Seluruh Indonesia)
  const btnToggleMap     = document.getElementById('btnToggleMap');
  const btnToggleMapText = document.getElementById('btnToggleMapText');
  const mapDrawer        = document.getElementById('mapPickerDrawer');
  const alamatInput      = document.getElementById('alamat_rumah');
  const mapSearchInput   = document.getElementById('mapSearchInput');
  const btnMapSearch     = document.getElementById('btnMapSearch');
  const mapStatusEl      = document.getElementById('mapPickerStatus');

  if (btnToggleMap && mapDrawer && alamatInput && typeof L !== 'undefined') {
    let mapInstance = null;
    let mapMarker   = null;

    if (mapSearchInput) {
      mapSearchInput.placeholder = 'Cari alamat, kelurahan, kota di Indonesia, atau tempel koordinat...';
    }

    const searchResultsEl = document.createElement('div');
    searchResultsEl.className = 'map-search-results';
    searchResultsEl.setAttribute('hidden', '');
    const searchBarEl = mapDrawer.querySelector('.map-search-bar');
    if (searchBarEl) {
      searchBarEl.insertAdjacentElement('afterend', searchResultsEl);
    }

    // Titik awal saat peta pertama kali dibuka
    const defaultCoords = [-6.5971, 106.8060];

    function formatAlamatLengkap(data) {
      const addr = data.address || {};
      const bagian = [
        addr.road || addr.pedestrian || addr.footway || addr.path,
        addr.hamlet || addr.neighbourhood || addr.quarter || addr.residential,
        addr.village || addr.suburb,
        addr.city_district || addr.municipality,
        addr.city || addr.county,
        addr.state,
        addr.postcode
      ].filter(Boolean);

      const unik = bagian.filter(
        (item, idx) => idx === 0 || item.toLowerCase() !== bagian[idx - 1].toLowerCase()
      );
      return unik.length >= 2 ? unik.join(', ') : (data.display_name || '');
    }

    async function ambilAlamatDariTitik(lat, lng) {
      if (mapStatusEl) {
        mapStatusEl.textContent = 'Mengambil detail alamat dari titik lokasi...';
      }
      try {
        const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1&accept-language=id`;
        const res = await fetch(url);
        const data = await res.json();

        const alamatJadi = data ? formatAlamatLengkap(data) : '';
        if (alamatJadi) {
          alamatInput.value = alamatJadi;
          if (mapStatusEl) {
            mapStatusEl.textContent = `Titik dipilih (${lat.toFixed(5)}, ${lng.toFixed(5)}) — Alamat otomatis terisi.`;
          }
        } else if (mapStatusEl) {
          mapStatusEl.textContent = 'Alamat tidak ditemukan di titik ini, coba geser pin ke jalan terdekat.';
        }
      } catch (err) {
        if (mapStatusEl) {
          mapStatusEl.textContent = 'Gagal memuat detail alamat otomatis. Periksa koneksi internet.';
        }
      }
    }

    function pasangAtauPindahPin(lat, lng, autoIsiAlamat = true, zoomLevel = 18) {
      if (!mapInstance) return;

      if (!mapMarker) {
        mapMarker = L.marker([lat, lng], { draggable: true }).addTo(mapInstance);
        mapMarker.on('dragend', () => {
          const pos = mapMarker.getLatLng();
          ambilAlamatDariTitik(pos.lat, pos.lng);
        });
      } else {
        mapMarker.setLatLng([lat, lng]);
      }

      mapInstance.setView([lat, lng], zoomLevel);
      if (autoIsiAlamat) {
        ambilAlamatDariTitik(lat, lng);
      }
    }

    async function cariDariApi(kataKunci) {
      // Pencarian mencakup seluruh Indonesia (Sabang sampai Merauke) tanpa bias kota tertentu
      const photonUrl = `https://photon.komoot.io/api/?q=${encodeURIComponent(kataKunci)}&bbox=95.0,-11.0,141.0,6.0&limit=6`;
      const nomUrl    = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(kataKunci)}&countrycodes=id&limit=6&addressdetails=1&accept-language=id`;

      const [photonRes, nomRes] = await Promise.allSettled([
        fetch(photonUrl).then((r) => r.json()),
        fetch(nomUrl).then((r) => r.json())
      ]);

      const gabungan = [];

      if (photonRes.status === 'fulfilled' && Array.isArray(photonRes.value.features)) {
        photonRes.value.features.forEach((f) => {
          const [lng, lat] = f.geometry.coordinates;
          const p = f.properties || {};
          const country = (p.countrycode || '').toUpperCase();
          if (country && country !== 'ID') return;

          const label = [p.name, p.street, p.locality || p.district, p.city || p.county, p.state]
            .filter(Boolean)
            .join(', ');
          if (label) {
            gabungan.push({ label, lat, lng });
          }
        });
      }

      if (nomRes.status === 'fulfilled' && Array.isArray(nomRes.value)) {
        nomRes.value.forEach((item) => {
          gabungan.push({
            label: item.display_name,
            lat: parseFloat(item.lat),
            lng: parseFloat(item.lon)
          });
        });
      }

      // Hapus titik duplikat yang jaraknya berdekatan
      const unik = [];
      gabungan.forEach((item) => {
        const sudahAda = unik.some(
          (u) => Math.abs(u.lat - item.lat) < 0.0005 && Math.abs(u.lng - item.lng) < 0.0005
        );
        if (!sudahAda) unik.push(item);
      });

      return unik.slice(0, 8);
    }

    async function cariLokasiDiPeta() {
      const query = mapSearchInput ? mapSearchInput.value.trim() : '';
      if (!query) return;

      searchResultsEl.setAttribute('hidden', '');
      searchResultsEl.innerHTML = '';

      // 1. Cek jika user menempel koordinat atau URL Google Maps dari wilayah mana pun
      const coordMatch = query.match(/(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/);
      if (coordMatch) {
        const lat = parseFloat(coordMatch[1]);
        const lng = parseFloat(coordMatch[2]);
        pasangAtauPindahPin(lat, lng, true, 19);
        return;
      }

      if (mapStatusEl) {
        mapStatusEl.textContent = `Mencari "${query}" di seluruh Indonesia...`;
      }

      try {
        let hasil = await cariDariApi(query);

        // 2. Jika nama tempat spesifik tidak ketemu, coba cari nama wilayah/jalan di bagian akhir query
        if (hasil.length === 0) {
          const kataList = query.split(/[\s,]+/).filter(Boolean);
          if (kataList.length >= 2) {
            const wilayahFallback = kataList.slice(-2).join(' ');
            hasil = await cariDariApi(wilayahFallback);
            if (hasil.length > 0 && mapStatusEl) {
              mapStatusEl.textContent = `Nama tempat spesifik tidak ada di database teks. Pilih area "${wilayahFallback}" di bawah, lalu klik langsung titiknya di peta:`;
            }
          }
        }

        if (hasil.length === 0) {
          if (mapStatusEl) {
            mapStatusEl.textContent = `Lokasi "${query}" tidak ditemukan. Coba ketik nama kelurahan/kecamatan/kota, atau tempel koordinat Google Maps.`;
          }
          return;
        }

        if (hasil.length === 1) {
          pasangAtauPindahPin(hasil[0].lat, hasil[0].lng, true, 17);
          return;
        }

        if (!mapStatusEl.textContent.includes('Pilih area')) {
          mapStatusEl.textContent = `Ditemukan ${hasil.length} lokasi, pilih yang paling sesuai:`;
        }

        hasil.forEach((item) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'map-result-item';
          btn.textContent = item.label;
          btn.addEventListener('click', () => {
            searchResultsEl.setAttribute('hidden', '');
            pasangAtauPindahPin(item.lat, item.lng, true, 18);
          });
          searchResultsEl.appendChild(btn);
        });
        searchResultsEl.removeAttribute('hidden');
      } catch (err) {
        if (mapStatusEl) {
          mapStatusEl.textContent = 'Gagal mencari lokasi. Periksa koneksi internet.';
        }
      }
    }

    function inisialisasiPeta() {
      if (mapInstance) return;

      const googleJalan = L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
        maxZoom: 21,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
        attribution: '&copy; Google Maps'
      });

      const googleSatelit = L.tileLayer('https://{s}.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
        maxZoom: 21,
        subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
        attribution: '&copy; Google Maps Satelit'
      });

      mapInstance = L.map('alamatMap', {
        center: defaultCoords,
        zoom: 14,
        layers: [googleJalan]
      });

      L.control.layers(
        {
          'Peta Jalan': googleJalan,
          'Satelit (Rumah & Gang)': googleSatelit
        },
        null,
        { position: 'topright', collapsed: false }
      ).addTo(mapInstance);

      mapInstance.on('click', (e) => {
        searchResultsEl.setAttribute('hidden', '');
        pasangAtauPindahPin(e.latlng.lat, e.latlng.lng, true, Math.max(mapInstance.getZoom(), 18));
      });
    }

    btnToggleMap.addEventListener('click', () => {
      const sedangTutup = mapDrawer.hasAttribute('hidden');

      if (sedangTutup) {
        mapDrawer.removeAttribute('hidden');
        btnToggleMap.classList.add('is-open');
        btnToggleMap.setAttribute('aria-expanded', 'true');
        if (btnToggleMapText) btnToggleMapText.textContent = 'Tutup Peta';

        inisialisasiPeta();
        setTimeout(() => {
          mapInstance.invalidateSize();
        }, 120);
      } else {
        mapDrawer.setAttribute('hidden', '');
        btnToggleMap.classList.remove('is-open');
        btnToggleMap.setAttribute('aria-expanded', 'false');
        if (btnToggleMapText) btnToggleMapText.textContent = 'Pilih Titik Peta';
      }
    });

    if (btnMapSearch) {
      btnMapSearch.addEventListener('click', cariLokasiDiPeta);
    }

    if (mapSearchInput) {
      mapSearchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          cariLokasiDiPeta();
        }
      });
    }
  }

  // 4. Notifikasi SweetAlert2 setelah Submit Tambah / Edit Pegawai
  const { alertType, alertMessage, alertNama, alertNip, alertAction } = document.body.dataset;

  if (alertType && typeof Swal !== 'undefined') {
    const isSuccess = alertType === 'success';
    const judul = isSuccess
      ? (alertAction === 'updated' ? 'Data Berhasil Diperbarui' : 'Data Berhasil Disimpan')
      : 'Periksa Kembali Isian';

    Swal.fire({
      icon: isSuccess ? 'success' : 'error',
      title: judul,
      text: alertMessage || '',
      footer: isSuccess && alertNama
        ? `<strong>${alertNama}</strong> (NIP: ${alertNip || '-'})`
        : '',
      confirmButtonText: isSuccess ? 'Selesai' : 'Perbaiki',
      confirmButtonColor: '#13294B'
    });
  }
});