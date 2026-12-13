<?php
/**
 * @var string $nama_user       Nama pelanggan yang login
 * @var array  $pesanan         Data utama pesanan dari tabel `pesanan`
 * @var array  $detail_items    Daftar item cucian dari tabel `detail_pesanan`
 * @var bool   $sudah_ditimbang Status apakah cucian sudah ditimbang petugas
 * @var string $link_wa_admin   Tautan WhatsApp otomatis untuk konfirmasi ke Admin
 */
$isQris = (($pesanan['metode_bayar'] ?? '') === 'QRIS');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan - Laundry Nasywa</title>
    <link rel="stylesheet" href="<?= base_url('css/home.css'); ?>">
    <link rel="stylesheet" href="<?= base_url('css/user-pages.css'); ?>">
</head>
<body>
    <div class="app-container" style="padding-bottom: 90px;">
        <!-- Header Halaman -->
        <header class="subpage-header">
            <a href="<?= base_url('user/riwayat'); ?>" class="subpage-back" title="Kembali">←</a>
            <div class="subpage-title">
                <h1>Detail & Pembayaran</h1>
                <p><?= esc((string) $pesanan['kode_invoice']); ?></p>
            </div>
        </header>

        <!-- Notifikasi Sukses / Error -->
        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert-box alert-success">✅ <?= esc((string) session()->getFlashdata('success')); ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert-box alert-error">⚠️ <?= esc((string) session()->getFlashdata('error')); ?></div>
        <?php endif; ?>

        <!-- 1. STATUS & INFO PENJEMPUTAN -->
        <section class="detail-card">
            <h3>Status & Jadwal Penjemputan</h3>
            <div class="info-row">
                <span>Status Cucian</span>
                <span class="badge-status"><?= esc((string) $pesanan['status_pesanan']); ?></span>
            </div>
            <div class="info-row">
                <span>Tanggal & Jam Jemput</span>
                <strong><?= esc((string) $pesanan['tanggal_pickup']); ?> (<?= esc((string) $pesanan['jam_pickup']); ?>)</strong>
            </div>
            <div class="info-row">
                <span>Metode Pembayaran</span>
                <strong><?= esc((string) $pesanan['metode_bayar']); ?></strong>
            </div>
            <div class="info-row">
                <span>Alamat Penjemputan</span>
                <strong><?= esc((string) $pesanan['alamat_pickup']); ?></strong>
            </div>
            <?php if (!empty($pesanan['titik_maps'])) : ?>
                <div class="info-row">
                    <span>Titik Lokasi</span>
                    <a href="<?= esc((string) $pesanan['titik_maps']); ?>" target="_blank" rel="noopener noreferrer" class="btn-outline-maps">
                        Buka Google Maps ↗
                    </a>
                </div>
            <?php endif; ?>
            <?php if (!empty($pesanan['catatan_khusus'])) : ?>
                <div class="info-row">
                    <span>Catatan</span>
                    <strong><?= esc((string) $pesanan['catatan_khusus']); ?></strong>
                </div>
            <?php endif; ?>
        </section>

        <!-- 2. RINCIAN CUCIAN & BIAYA -->
        <section class="detail-card">
            <h3>Rincian Cucian & Tagihan</h3>

            <?php if (!empty($detail_items)) : ?>
                <?php foreach ($detail_items as $item) : ?>
                    <div class="item-line">
                        <div>
                            <strong><?= esc((string) ($item['nama_layanan'] ?? 'Layanan Laundry')); ?></strong>
                            <div style="font-size:12px;color:#6b7280;">
                                Jumlah: <?= (int) $item['jumlah_kantong']; ?> kantong
                                <?php if ($item['berat_aktual'] !== null && (float) $item['berat_aktual'] > 0) : ?>
                                    • Berat aktual: <strong><?= esc((string) $item['berat_aktual']); ?> <?= esc((string) ($item['satuan'] ?? 'kg')); ?></strong>
                                <?php else : ?>
                                    • <em>Menunggu timbangan kurir</em>
                                <?php endif; ?>
                            </div>
                        </div>
                        <strong>Rp <?= number_format((int) $item['subtotal'], 0, ',', '.'); ?></strong>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div class="info-row" style="margin-top:10px;">
                <span>Ongkos Kirim</span>
                <strong>Rp <?= number_format((int) $pesanan['ongkir'], 0, ',', '.'); ?></strong>
            </div>
            <div class="info-row">
                <span>Biaya Layanan / Kecepatan</span>
                <strong>Rp <?= number_format((int) $pesanan['biaya_layanan'], 0, ',', '.'); ?></strong>
            </div>

            <div class="total-highlight">
                <span><?= $sudah_ditimbang ? 'Total Tagihan Akhir' : 'Total Sementara (Belum Ditimbang)'; ?></span>
                <strong>Rp <?= number_format((int) $pesanan['total_harga'], 0, ',', '.'); ?></strong>
            </div>
        </section>

        <!-- 3. BAGIAN PEMBAYARAN QRIS STATIS / TUNAI -->
        <section class="detail-card">
            <h3>Pembayaran (<?= esc((string) $pesanan['metode_bayar']); ?>)</h3>

            <?php if ($isQris) : ?>
                <?php if (!$sudah_ditimbang) : ?>
                    <div class="alert-box alert-info-pastel" style="margin-bottom:0;">
                        ⏳ <strong>Menunggu Penimbangan:</strong> Kode QRIS dan formulir unggah bukti transfer akan terbuka otomatis setelah selesai di timbang cucian Anda dan mengirimkan total tagihan akhir melalui WhatsApp.
                    </div>
                <?php else : ?>
                    <p style="font-size:13px;color:#4b5563;margin-top:0;">
                        Silakan pindai (scan) kode QRIS di bawah ini menggunakan aplikasi Mobile Banking atau E-Wallet Anda, lalu masukkan nominal tepat sebesar <strong>Rp <?= number_format((int) $pesanan['total_harga'], 0, ',', '.'); ?></strong>.
                    </p>

                    <div class="qris-box">
                        <img
                            src="<?= base_url('images/qris-laundry.png'); ?>"
                            alt="QRIS Laundry Nasywa"
                            class="qris-img"
                            onerror="this.style.display='none'; document.getElementById('qrisFallbackBox').hidden=false;"
                        >
                        <div id="qrisFallbackBox" class="qris-fallback" hidden>
                            <strong>Gambar QRIS Belum Dipasang</strong><br>
                            Simpan file gambar kode QRIS toko di folder <code>public/images/qris-laundry.png</code> agar tampil di sini.
                        </div>
                        <div style="margin-top:8px;font-size:12px;color:#5b21b6;font-weight:600;">
                            A.N. LAUNDRY NASYWA • Nominal: Rp <?= number_format((int) $pesanan['total_harga'], 0, ',', '.'); ?>
                        </div>
                    </div>

                    <!-- Tampilkan Bukti Bayar Jika Sudah Pernah Diunggah -->
                    <?php if (!empty($pesanan['bukti_bayar'])) : ?>
                        <div class="alert-box alert-success">
                            ✅ Bukti transfer sudah diunggah. Menunggu verifikasi Admin.
                            <div style="text-align:center;">
                                <img src="<?= base_url(esc((string) $pesanan['bukti_bayar'])); ?>" alt="Bukti Transfer QRIS" class="bukti-preview">
                            </div>
                        </div>
                        <a href="<?= esc($link_wa_admin); ?>" target="_blank" rel="noopener noreferrer" class="btn-wa-full">
                            💬 Konfirmasi Pembayaran via WhatsApp Admin
                        </a>
                    <?php endif; ?>

                    <!-- Form Unggah / Ganti Bukti Transfer QRIS -->
                    <form action="<?= base_url('user/upload-bukti/' . (int) $pesanan['id']); ?>" method="post" enctype="multipart/form-data" style="margin-top:12px;">
                        <?= csrf_field(); ?>
                        <div class="profile-field">
                            <label for="bukti_bayar">
                                <?= !empty($pesanan['bukti_bayar']) ? 'Ganti Foto Bukti Transfer (Opsional)' : 'Unggah Foto / Screenshot Bukti Transfer QRIS'; ?>
                            </label>
                            <input type="file" id="bukti_bayar" name="bukti_bayar" accept="image/*" required>
                            <small style="font-size:11px;color:#6b7280;">Format JPG, PNG, atau WEBP (maksimal 3 MB).</small>
                        </div>
                        <button type="submit" class="btn-purple-full">
                            <?= !empty($pesanan['bukti_bayar']) ? 'Perbarui Bukti Pembayaran' : 'Kirim Bukti Pembayaran QRIS'; ?>
                        </button>
                    </form>
                <?php endif; ?>
            <?php else : ?>
                <div class="alert-box alert-info-pastel" style="margin-bottom:0;">
                    💵 <strong>Pembayaran Tunai (COD):</strong> Siapkan uang tunai sebesar <strong>Rp <?= number_format((int) $pesanan['total_harga'], 0, ',', '.'); ?></strong> untuk dibayarkan langsung kepada kurir saat penjemputan atau pengantaran cucian.
                </div>
            <?php endif; ?>
        </section>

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