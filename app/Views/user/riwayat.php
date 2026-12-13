<?php
/**
 * @var string $nama_user      Nama pelanggan yang login
 * @var array  $daftar_pesanan Daftar seluruh pesanan milik pelanggan
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pesanan - Laundry Nasywa</title>
    <link rel="stylesheet" href="<?= base_url('css/home.css'); ?>">
    <link rel="stylesheet" href="<?= base_url('css/user-pages.css'); ?>">
</head>
<body>
    <div class="app-container" style="padding-bottom: 90px;">
        <header class="subpage-header">
            <a href="<?= base_url('user/home'); ?>" class="subpage-back" title="Kembali ke Beranda">←</a>
            <div class="subpage-title">
                <h1>Riwayat Pesanan</h1>
                <p>Daftar transaksi laundry milik <?= esc($nama_user); ?></p>
            </div>
        </header>

        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert-box alert-success">✅ <?= esc((string) session()->getFlashdata('success')); ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert-box alert-error">⚠️ <?= esc((string) session()->getFlashdata('error')); ?></div>
        <?php endif; ?>

        <?php if (!empty($daftar_pesanan)) : ?>
            <?php foreach ($daftar_pesanan as $pesanan) : ?>
                <article class="history-card">
                    <div class="history-top">
                        <span class="history-invoice"><?= esc((string) $pesanan['kode_invoice']); ?></span>
                        <span class="badge-status"><?= esc((string) $pesanan['status_pesanan']); ?></span>
                    </div>

                    <div class="history-meta">
                        📅 Jemput: <strong><?= esc((string) $pesanan['tanggal_pickup']); ?></strong> (<?= esc((string) $pesanan['jam_pickup']); ?>)
                    </div>
                    <div class="history-meta">
                        💳 Metode: <strong><?= esc((string) $pesanan['metode_bayar']); ?></strong>
                        <?php if (($pesanan['metode_bayar'] ?? '') === 'QRIS') : ?>
                            • <?= !empty($pesanan['bukti_bayar']) ? '<span style="color:#16a34a;font-weight:600;">Bukti Terunggah</span>' : '<span style="color:#d97706;">Belum Upload Bukti</span>'; ?>
                        <?php endif; ?>
                    </div>

                    <div class="history-bottom">
                        <div>
                            <span style="font-size:11px;color:#6b7280;display:block;">Total Tagihan</span>
                            <strong style="font-size:15px;color:#7c3aed;">Rp <?= number_format((int) $pesanan['total_harga'], 0, ',', '.'); ?></strong>
                        </div>
                        <a href="<?= base_url('user/detail/' . (int) $pesanan['id']); ?>" class="btn-outline-maps">
                            Detail & Bayar →
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else : ?>
            <div class="detail-card" style="text-align:center;padding:28px 16px;">
                <div style="font-size:36px;margin-bottom:8px;">🧺</div>
                <h3 style="border:none;margin-bottom:6px;">Belum Ada Riwayat Pesanan</h3>
                <p style="font-size:13px;color:#6b7280;margin-bottom:14px;">
                    Anda belum pernah membuat pesanan laundry. Yuk mulai pesan penjemputan pertama Anda!
                </p>
                <a href="<?= base_url('user/order'); ?>" class="btn-purple-full">+ Buat Pesanan Sekarang</a>
            </div>
        <?php endif; ?>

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
            <a href="<?= base_url('user/riwayat'); ?>" class="nav-item active">
                <span class="nav-icon">🧾</span>
                <span class="nav-label">Riwayat</span>
            </a>
            <a href="<?= base_url('user/profil'); ?>" class="nav-item">
                <span class="nav-icon">👤</span>
                <span class="nav-label">Profil</span>
            </a>
        </nav>
    </div>
</body>
</html>