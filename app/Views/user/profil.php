<?php
/**
 * @var string $nama_user Nama pelanggan yang login
 * @var array  $user      Data profil pelanggan (id, nama, email, no_whatsapp, alamat_default)
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Laundry Nasywa</title>
    <link rel="stylesheet" href="<?= base_url('css/home.css'); ?>">
    <link rel="stylesheet" href="<?= base_url('css/user-pages.css'); ?>">
</head>
<body>
    <div class="app-container" style="padding-bottom: 90px;">
        <header class="subpage-header">
            <a href="<?= base_url('user/home'); ?>" class="subpage-back" title="Kembali ke Beranda">←</a>
            <div class="subpage-title">
                <h1>Profil Pelanggan</h1>
                <p>Kelola informasi akun & alamat penjemputan</p>
            </div>
        </header>

        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert-box alert-success">✅ <?= esc((string) session()->getFlashdata('success')); ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert-box alert-error">⚠️ <?= esc((string) session()->getFlashdata('error')); ?></div>
        <?php endif; ?>

        <!-- 1. FORM UBAH DATA PROFIL & ALAMAT DEFAULT -->
        <section class="detail-card">
            <h3>Informasi Pribadi & Alamat</h3>
            <form action="<?= base_url('user/profil/update'); ?>" method="post">
                <?= csrf_field(); ?>

                <div class="profile-field">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" value="<?= esc((string) old('nama', $user['nama'] ?? '')); ?>" required>
                </div>

                <div class="profile-field">
                    <label for="email">Email Akun (Tidak dapat diubah)</label>
                    <input type="email" id="email" value="<?= esc((string) ($user['email'] ?? '')); ?>" readonly>
                </div>

                <div class="profile-field">
                    <label for="no_whatsapp">Nomor WhatsApp Aktif</label>
                    <input type="tel" id="no_whatsapp" name="no_whatsapp" value="<?= esc((string) old('no_whatsapp', $user['no_whatsapp'] ?? '')); ?>" placeholder="Contoh: 081234567890" required>
                </div>

                <div class="profile-field">
                    <label for="alamat_default">Alamat Lengkap Default (Otomatis terisi saat order)</label>
                    <textarea id="alamat_default" name="alamat_default" rows="3" placeholder="Tulis alamat rumah lengkap & patokan"><?= esc((string) old('alamat_default', $user['alamat_default'] ?? '')); ?></textarea>
                </div>

                <button type="submit" class="btn-purple-full">Simpan Perubahan Profil</button>
            </form>
        </section>

        <!-- 2. FORM GANTI KATA SANDI -->
        <section class="detail-card">
            <h3>Keamanan Kata Sandi</h3>
            <form action="<?= base_url('user/profil/password'); ?>" method="post">
                <?= csrf_field(); ?>

                <div class="profile-field">
                    <label for="password_lama">Kata Sandi Lama</label>
                    <input type="password" id="password_lama" name="password_lama" placeholder="Masukkan kata sandi saat ini" required>
                </div>

                <div class="profile-field">
                    <label for="password_baru">Kata Sandi Baru (Minimal 6 karakter)</label>
                    <input type="password" id="password_baru" name="password_baru" placeholder="Masukkan kata sandi baru" required>
                </div>

                <div class="profile-field">
                    <label for="konfirmasi_password">Ulangi Kata Sandi Baru</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ketik ulang kata sandi baru" required>
                </div>

                <button type="submit" class="btn-purple-full">Perbarui Kata Sandi</button>
            </form>
        </section>

        <!-- Tombol Keluar Akun -->
        <div style="margin-top:8px;">
            <a href="<?= base_url('auth/logout'); ?>" class="btn-purple-full" style="background:#ef4444;">
                Keluar dari Akun
            </a>
        </div>

        <!-- Bilah Navigasi Bawah -->
        <nav class="bottom-nav">
            <a href="<?= base_url('user/home'); ?>" class="nav-item">
                <span class="nav-icon">🏠</span>
                <span class="nav-label">Beranda</span>
            </a>
            <a href="<?= base_url('user/order'); ?>" class="nav-item">
                <span class="nav-icon">➕</span>
                <span class="nav-label">Pesan</span>
            </a>
            <a href="<?= base_url('user/riwayat'); ?>" class="nav-item">
                <span class="nav-icon">🧾</span>
                <span class="nav-label">Riwayat</span>
            </a>
            <a href="<?= base_url('user/profil'); ?>" class="nav-item active">
                <span class="nav-icon">👤</span>
                <span class="nav-label">Profil</span>
            </a>
        </nav>
    </div>
</body>
</html>