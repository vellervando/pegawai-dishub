const togglePassword = document.querySelector('#togglePassword');
const password = document.querySelector('#passwordInput');

if (togglePassword && password) {
    togglePassword.addEventListener('click', function () {
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });
}

const urlParams = new URLSearchParams(window.location.search);
const pesan = urlParams.get('pesan');

if (pesan === 'gagal') {
    Swal.fire({
        html: `
            <div class="modal-badge-error">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h3 class="modal-title-clean">Gagal Masuk</h3>
            <p class="modal-desc-clean">Username atau kata sandi tidak sesuai. Silakan periksa kembali data Anda.</p>
        `,
        buttonsStyling: false,
        customClass: {
            popup: 'clean-popup',
            confirmButton: 'btn-clean-primary'
        },
        confirmButtonText: 'Coba Lagi'
    });
    window.history.replaceState(null, null, window.location.pathname);
} else if (pesan === 'kosong') {
    Swal.fire({
        html: `
            <div class="modal-badge-warn">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
            <h3 class="modal-title-clean">Data Belum Lengkap</h3>
            <p class="modal-desc-clean">Harap isi username dan kata sandi terlebih dahulu untuk melanjutkan.</p>
        `,
        buttonsStyling: false,
        customClass: {
            popup: 'clean-popup',
            confirmButton: 'btn-clean-primary'
        },
        confirmButtonText: 'Mengerti'
    });
    window.history.replaceState(null, null, window.location.pathname);
}