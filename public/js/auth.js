// js kusus halaman Views/auth/login.php
// Menunggu seluruh elemen HTML selesai dimuat browser sebelum menjalankan script
document.addEventListener('DOMContentLoaded', function () {

    // ========================================================================
    // 1. LOGIKA PERPINDAHAN TAB (MASUK <-> DAFTAR)
    // ========================================================================
    const tabButtons = document.querySelectorAll('.tab-btn');
    const authForms  = document.querySelectorAll('.auth-form');

    tabButtons.forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            // Hapus kelas 'active' dari semua tombol tab dan semua form
            tabButtons.forEach(btn => btn.classList.remove('active'));
            authForms.forEach(form => form.classList.remove('active'));

            // Tambahkan kelas 'active' pada tombol yang baru saja diklik
            this.classList.add('active');

            // Ambil ID form tujuan dari atribut 'data-target' tombol tersebut, lalu tampilkan
            const targetFormId = this.getAttribute('data-target');
            document.getElementById(targetFormId).classList.add('active');
        });
    });

    // ========================================================================
    // 2. LOGIKA IKON MATA (LIHAT / SEMBUNYIKAN PASSWORD)
    // ========================================================================
    const toggleButtons = document.querySelectorAll('.toggle-password');

    toggleButtons.forEach(function (tombolMata) {
        tombolMata.addEventListener('click', function () {
            // Mengambil ID kotak input password yang terhubung dengan tombol mata ini
            const inputId = this.getAttribute('data-input');
            const inputPassword = document.getElementById(inputId);

            // Ubah tipe input antara 'password' (titik-titik) dan 'text' (terbaca)
            if (inputPassword.type === 'password') {
                inputPassword.type = 'text';
                this.textContent = '🙈'; // Ubah ikon saat password terlihat
            } else {
                inputPassword.type = 'password';
                this.textContent = '👁️'; // Kembalikan ikon mata saat disembunyikan
            }
        });
    });

});