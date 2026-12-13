<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laundry Nasywa</title>
    <!-- memanggil css kusus dari public/css/auth.css ke halaman login&daftar -->
    <link rel="stylesheet" href="<?= base_url('css/auth.css'); ?>">
</head>
<body>

    <div class="auth-container">
        <!-- bagian header/logo brand -->
        <div class="auth-header">
        <div class="brand-badge">🧺 </div>
        <h1>Laundry Nasywa</h1>
        <p>Solusi cucian bersih, wangi & antar-jemput</p>
        </div>

        <!-- KOTAK NOIFIKASI (muncul otomatis jika ada pesanan sukses atau eror dari controler) -->
        <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success">
            <?= session()->getFlashdata('success'); ?>
        </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert alert-error">
                <?= session()->getFlashdata('error'); ?>
            </div>
        <?php endif; ?>
    

    <!-- KARTU UTAMA FORM -->
    <div class="auth-card">
            <?php
                // mengecek apakah tab 'daftar' harus terbuka otomatis (misal saat validasi daftar gagal)
                $activeTab = session()->getFlashdata('active_tab') ?? 'masuk'; 
            ?>
            <!-- Navigasi tab : masuk dan daftar -->
            <div class="tab-buttons">
                <button type="button" class="tab-btn <?= ($activeTab === 'masuk') ? 'active' : ''; ?>" data-target="form-masuk">
                    Masuk
                </button>
                <button type="button" class="tab-btn <?= ($activeTab === 'daftar') ? 'active' : ''; ?>" data-target="form-daftar">
                    Daftar
                </button>
            </div>

            <!-- =============================================================== -->
            <!-- FORM 1: MASUK (LOGIN)                                           -->
            <!-- =============================================================== -->
            <form id="form-masuk" class="auth-form <?= ($activeTab === 'masuk') ? 'active' : ''; ?>" action="<?= base_url('auth/login'); ?>" method="POST">
                <!-- Token keamanan CSRF bawaan CodeIgniter 4 untuk mencegah pemalsuan form -->
                <?= csrf_field(); ?>

                <div class="form-group">
                    <label for="login_id">Email atau No. WhatsApp</label>
                    <input type="text" id="login_id" name="login_id" placeholder="Contoh: 081234567890" value="<?= old('login_id'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="login_password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="login_password" name="password" placeholder="Masukkan password Anda" required>
                        <!-- Tombol ikon mata untuk mengintip password (diatur oleh auth.js) -->
                        <button type="button" class="toggle-password" data-input="login_password" aria-label="Lihat Password">
                            👁️
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Log in</button>
            </form>

            <!-- =============================================================== -->
            <!-- FORM 2: DAFTAR AKUN BARU (REGISTER)                             -->
            <!-- =============================================================== -->
            <form id="form-daftar" class="auth-form <?= ($activeTab === 'daftar') ? 'active' : ''; ?>" action="<?= base_url('auth/daftar'); ?>" method="POST">
                <?= csrf_field(); ?>

                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap Anda" value="<?= old('nama'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="no_whatsapp">No. WhatsApp Aktif</label>
                    <input type="tel" id="no_whatsapp" name="no_whatsapp" placeholder="Contoh: 081234567890" value="<?= old('no_whatsapp'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="optional-text">(Opsional)</span></label>
                    <input type="email" id="email" name="email" placeholder="Contoh: nama@email.com" value="<?= old('email'); ?>">
                </div>

                <div class="form-group">
                    <label for="daftar_password">Buat Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="daftar_password" name="password" placeholder="Minimal 6 karakter" required>
                        <button type="button" class="toggle-password" data-input="daftar_password" aria-label="Lihat Password">
                            👁️
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-primary">Daftar Sekarang</button>
            </form>
        </div>
    </div>

    <!-- memanggil file js kusus halaman auht dari folder public/js/auth js -->
    <script src="<?= base_url('js/auth.js'); ?>"></script>
</body>
</html>