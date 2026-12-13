// Menunggu seluruh elemen HTML selesai dimuat sebelum memasang event listener
document.addEventListener('DOMContentLoaded', function () {

    // =========================================================================
    // 1. PENGATURAN TOMBOL PIL KECEPATAN (REGULER +RP 0 VS KILAT +RP 2.500)
    // =========================================================================
    const pillButtons = document.querySelectorAll('.pill-btn');

    pillButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            // Mengambil nama grup ('kiloan' atau 'satuan') dan ID daftar tujuan ('...-reguler' atau '...-kilat')
            const group    = this.getAttribute('data-group');
            const targetId = this.getAttribute('data-target');

            // Menonaktifkan status aktif pada semua tombol pil di grup yang sama
            document.querySelectorAll('.pill-btn[data-group="' + group + '"]').forEach(function (b) {
                b.classList.remove('active');
                b.setAttribute('aria-pressed', 'false');
            });

            // Menyembunyikan seluruh daftar harga pada grup yang sama terlebih dahulu
            document.querySelectorAll('.price-list[data-group-list="' + group + '"]').forEach(function (list) {
                list.classList.remove('active');
            });

            // Mengaktifkan tombol pil yang baru diklik dan menampilkan daftar harga yang sesuai
            this.classList.add('active');
            this.setAttribute('aria-pressed', 'true');

            const targetList = document.getElementById(targetId);
            if (targetList) {
                targetList.classList.add('active');
            }
        });
    });

    // =========================================================================
    // 2. PENGATURAN MODAL KONFIRMASI KELUAR
    // =========================================================================
    const btnOpenLogout   = document.getElementById('btnOpenLogout');
    const btnCancelLogout = document.getElementById('btnCancelLogout');
    const logoutModal     = document.getElementById('logoutModal');

    // Membuka modal konfirmasi saat tombol "Keluar" diklik
    if (btnOpenLogout && logoutModal) {
        btnOpenLogout.addEventListener('click', function () {
            logoutModal.classList.add('show');
        });
    }

    // Menutup modal konfirmasi saat tombol "Batal" diklik
    if (btnCancelLogout && logoutModal) {
        btnCancelLogout.addEventListener('click', function () {
            logoutModal.classList.remove('show');
        });
    }

    // Menutup modal jika area gelap di luar kotak modal diklik
    if (logoutModal) {
        logoutModal.addEventListener('click', function (e) {
            if (e.target === logoutModal) {
                logoutModal.classList.remove('show');
            }
        });
    }

});