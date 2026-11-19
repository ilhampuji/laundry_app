document.addEventListener('DOMContentLoaded', function () {

    // 1. Pengaturan Tombol Pil Kecepatan (Reguler 3 Hari vs Kilat 1 Hari)
    const pillButtons = document.querySelectorAll('.pill-btn');

    pillButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const group    = this.getAttribute('data-group');
            const targetId = this.getAttribute('data-target');

            document.querySelectorAll('.pill-btn[data-group="' + group + '"]').forEach(function (b) {
                b.classList.remove('active');
            });

            document.querySelectorAll('.price-list[data-group-list="' + group + '"]').forEach(function (list) {
                list.classList.remove('active');
            });

            this.classList.add('active');
            const targetList = document.getElementById(targetId);
            if (targetList) {
                targetList.classList.add('active');
            }
        });
    });

    // 2. Pengaturan Modal Konfirmasi Keluar
    const btnOpenLogout   = document.getElementById('btnOpenLogout');
    const btnCancelLogout = document.getElementById('btnCancelLogout');
    const logoutModal     = document.getElementById('logoutModal');

    if (btnOpenLogout && logoutModal) {
        btnOpenLogout.addEventListener('click', function () {
            logoutModal.classList.add('show');
        });
    }

    if (btnCancelLogout && logoutModal) {
        btnCancelLogout.addEventListener('click', function () {
            logoutModal.classList.remove('show');
        });
    }

    // Tutup modal jika area gelap di luar kotak diklik
    if (logoutModal) {
        logoutModal.addEventListener('click', function (e) {
            if (e.target === logoutModal) {
                logoutModal.classList.remove('show');
            }
        });
    }

});