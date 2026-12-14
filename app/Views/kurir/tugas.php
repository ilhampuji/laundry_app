<?php
/**
 * Dokumentasi variabel yang dikirim dari Controller Kurir::tugas():
 *
 * @var string $nama_kurir   Nama kurir yang sedang login
 * @var array  $daftar_ambil Daftar pesanan dengan status 'Menunggu Penjemputan'
 * @var array  $daftar_antar Daftar pesanan dengan status 'Siap Diantar'
 */

// Menentukan tab aktif dari parameter URL (?tab=ambil atau ?tab=antar), default 'ambil'
$tabAktif = (($_GET['tab'] ?? 'ambil') === 'antar') ? 'antar' : 'ambil';

// Menghitung jumlah tugas masing-masing tab untuk ditampilkan pada lencana (badge)
$jumlahAmbil = count($daftar_ambil);
$jumlahAntar = count($daftar_antar);

// Fungsi bantu untuk menyusun URL WhatsApp pelanggan secara aman (mengubah 08... menjadi 628...)
$buatLinkWa = static function (?string $nomorRaw, string $pesan): string {
    $angka = preg_replace('/[^0-9]/', '', (string) $nomorRaw);
    if ($angka === '') {
        return '';
    }
    if (str_starts_with($angka, '0')) {
        $angka = '62' . substr($angka, 1);
    }
    return 'https://wa.me/' . $angka . '?text=' . rawurlencode($pesan);
};

// Fungsi bantu untuk mengambil path foto tas dari kolom `foto_tas` atau dari teks `catatan_khusus`
$ambilPathFotoTas = static function (array $pesanan): ?string {
    if (!empty($pesanan['foto_tas'])) {
        return (string) $pesanan['foto_tas'];
    }
    $catatan = (string) ($pesanan['catatan_khusus'] ?? '');
    if (preg_match('/Foto tas laundry:\s*(uploads\/[^\s|]+)/i', $catatan, $cocok)) {
        return $cocok[1];
    }
    return null;
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Kurir - Laundry Nasywa</title>
    <!-- Menggunakan kembali CSS utama agar tampilan seragam dan ringan di perangkat mobile -->
    <link rel="stylesheet" href="<?= base_url('css/home.css'); ?>">
    <link rel="stylesheet" href="<?= base_url('css/user-pages.css'); ?>">
    <style>
        /* Gaya khusus navigasi Tab Ambil & Antar milik Kurir */
        .kurir-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            background: #f3e8ff;
            padding: 6px;
            border-radius: 14px;
            margin-bottom: 16px;
            border: 1px solid #e9d5ff;
        }
        .kurir-tab-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 8px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: #5b21b6;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .kurir-tab-btn.active {
            background: #7c3aed;
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(124, 58, 237, 0.25);
        }
        .tab-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            font-size: 11px;
            background: rgba(255, 255, 255, 0.25);
        }
        .kurir-tab-btn:not(.active) .tab-count {
            background: #e9d5ff;
            color: #5b21b6;
        }
        .action-links-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin: 10px 0;
        }
        .btn-maps-kurir {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 9px 10px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .btn-wa-kurir {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
            padding: 9px 10px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .photo-ref-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 8px;
        }
        .photo-ref-box {
            background: #faf7ff;
            border: 1px solid #e9d5ff;
            border-radius: 10px;
            padding: 6px;
            text-align: center;
            font-size: 11px;
            color: #5b21b6;
        }
        .photo-ref-box img {
            width: 100%;
            height: 90px;
            object-fit: cover;
            border-radius: 7px;
            display: block;
            margin-bottom: 4px;
        }
        .upload-evidence-box {
            margin-top: 12px;
            padding-top: 12px;
            border-top: 1px dashed #e9d5ff;
        }
    </style>
</head>
<body>
    <div class="app-container" style="padding-bottom: 40px;">
        <!-- =============================================================== -->
        <!-- 1. HEADER KURIR & TOMBOL KELUAR                                 -->
        <!-- =============================================================== -->
        <header class="home-header">
            <div class="user-greeting">
                <span class="greeting-sub">Panel Kurir Operasional 🛵</span>
                <h1><?= esc($nama_kurir); ?></h1>
            </div>
            <a href="<?= base_url('auth/logout'); ?>" class="btn-logout" style="text-decoration:none;">
                <span>Keluar</span>
            </a>
        </header>

        <!-- Notifikasi Sukses / Error -->
        <?php if (session()->getFlashdata('success')) : ?>
            <div class="alert-box alert-success">✅ <?= esc((string) session()->getFlashdata('success')); ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert-box alert-error">⚠️ <?= esc((string) session()->getFlashdata('error')); ?></div>
        <?php endif; ?>

        <!-- =============================================================== -->
        <!-- 2. NAVIGASI DUA TAB UTAMA: AMBIL (JEMPUT) & ANTAR               -->
        <!-- =============================================================== -->
        <div class="kurir-tabs" role="tablist">
            <button type="button" class="kurir-tab-btn <?= $tabAktif === 'ambil' ? 'active' : ''; ?>" data-tab="panelAmbil">
                <span>📥 Ambil</span>
                <span class="tab-count"><?= $jumlahAmbil; ?></span>
            </button>
            <button type="button" class="kurir-tab-btn <?= $tabAktif === 'antar' ? 'active' : ''; ?>" data-tab="panelAntar">
                <span>📤 Antar</span>
                <span class="tab-count"><?= $jumlahAntar; ?></span>
            </button>
        </div>

        <!-- =============================================================== -->
        <!-- 3. PANEL TAB 1: DAFTAR AMBIL / PENJEMPUTAN CUCIAN               -->
        <!-- =============================================================== -->
        <section id="panelAmbil" <?= $tabAktif === 'ambil' ? '' : 'hidden'; ?>>
            <?php if (!empty($daftar_ambil)) : ?>
                <?php foreach ($daftar_ambil as $item) : ?>
                    <?php
                        // Susun pesan WhatsApp sapaan penjemputan
                        $pesanWaJemput = "Halo Kak *" . ($item['nama_pelanggan'] ?? 'Pelanggan') . "*, saya kurir *Laundry Nasywa* sedang menuju lokasi untuk menjemput pesanan *" . $item['kode_invoice'] . "*. Mohon ditunggu ya!";
                        $urlWaJemput   = $buatLinkWa($item['wa_pelanggan'] ?? '', $pesanWaJemput);
                        $fotoPatokan   = !empty($item['foto_patokan']) ? (string) $item['foto_patokan'] : null;
                        $fotoTas       = $ambilPathFotoTas($item);
                    ?>
                    <article class="detail-card">
                        <div class="history-top">
                            <span class="history-invoice"><?= esc((string) $item['kode_invoice']); ?></span>
                            <span class="badge-status"><?= esc((string) $item['status_pesanan']); ?></span>
                        </div>

                        <div class="info-row">
                            <span>Pelanggan</span>
                            <strong><?= esc((string) ($item['nama_pelanggan'] ?? 'Pelanggan')); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Jadwal Jemput</span>
                            <strong><?= esc((string) $item['tanggal_pickup']); ?> • <?= esc((string) $item['jam_pickup']); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Alamat Lengkap</span>
                            <strong><?= esc((string) $item['alamat_pickup']); ?></strong>
                        </div>
                        <?php if (!empty($item['patokan_rumah'])) : ?>
                            <div class="info-row">
                                <span>Patokan</span>
                                <strong><?= esc((string) $item['patokan_rumah']); ?></strong>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($item['catatan_khusus'])) : ?>
                            <div class="info-row">
                                <span>Catatan</span>
                                <strong><?= esc((string) $item['catatan_khusus']); ?></strong>
                            </div>
                        <?php endif; ?>

                        <!-- Tombol Navigasi Google Maps & Chat WhatsApp Pelanggan -->
                        <div class="action-links-row">
                            <?php if (!empty($item['titik_maps'])) : ?>
                                <a href="<?= esc((string) $item['titik_maps']); ?>" target="_blank" rel="noopener noreferrer" class="btn-maps-kurir">
                                    📍 Buka Google Maps
                                </a>
                            <?php else : ?>
                                <a href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode((string) $item['alamat_pickup']); ?>" target="_blank" rel="noopener noreferrer" class="btn-maps-kurir">
                                    🔍 Cari Alamat di Maps
                                </a>
                            <?php endif; ?>

                            <?php if ($urlWaJemput !== '') : ?>
                                <a href="<?= esc($urlWaJemput); ?>" target="_blank" rel="noopener noreferrer" class="btn-wa-kurir">
                                    💬 Chat WA Pelanggan
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Pratinjau Foto Patokan Rumah & Foto Tas Laundry (Jika Ada) -->
                        <?php if ($fotoPatokan !== null || $fotoTas !== null) : ?>
                            <div class="photo-ref-grid">
                                <?php if ($fotoPatokan !== null) : ?>
                                    <a href="<?= base_url(esc($fotoPatokan)); ?>" target="_blank" rel="noopener noreferrer" class="photo-ref-box" style="text-decoration:none;">
                                        <img src="<?= base_url(esc($fotoPatokan)); ?>" alt="Foto Patokan Rumah">
                                        <span>🏠 Foto Patokan</span>
                                    </a>
                                <?php endif; ?>
                                <?php if ($fotoTas !== null) : ?>
                                    <a href="<?= base_url(esc($fotoTas)); ?>" target="_blank" rel="noopener noreferrer" class="photo-ref-box" style="text-decoration:none;">
                                        <img src="<?= base_url(esc($fotoTas)); ?>" alt="Foto Tas Laundry">
                                        <span>🛍️ Foto Tas Cucian</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Form Wajib Unggah Foto Bukti Penjemputan -->
                        <form action="<?= base_url('kurir/jemput/' . (int) $item['id']); ?>" method="post" enctype="multipart/form-data" class="upload-evidence-box">
                            <?= csrf_field(); ?>
                            <div class="profile-field" style="margin-bottom:8px;">
                                <label for="foto_jemput_<?= (int) $item['id']; ?>">
                                    📸 Foto Bukti Penjemputan Barang (Wajib)
                                </label>
                                <input type="file" id="foto_jemput_<?= (int) $item['id']; ?>" name="foto_jemput" accept="image/*" capture="environment" required>
                            </div>
                            <button type="submit" class="btn-purple-full" style="margin-top:4px;">
                                ✅ Konfirmasi Sudah Dijemput
                            </button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="detail-card" style="text-align:center;padding:28px 16px;">
                    <div style="font-size:34px;margin-bottom:8px;">📭</div>
                    <h3 style="border:none;margin-bottom:6px;">Belum Ada Tugas Penjemputan</h3>
                    <p style="font-size:13px;color:#6b7280;margin:0;">
                        Semua pesanan pelanggan saat ini sudah dijemput atau belum ada order baru masuk.
                    </p>
                </div>
            <?php endif; ?>
        </section>

        <!-- =============================================================== -->
        <!-- 4. PANEL TAB 2: DAFTAR ANTAR CUCIAN BERSIH KE PELANGGAN         -->
        <!-- =============================================================== -->
        <section id="panelAntar" <?= $tabAktif === 'antar' ? '' : 'hidden'; ?>>
            <?php if (!empty($daftar_antar)) : ?>
                <?php foreach ($daftar_antar as $item) : ?>
                    <?php
                        $isCod        = (($item['metode_bayar'] ?? '') === 'Tunai (COD)');
                        $totalTagihan = 'Rp ' . number_format((int) $item['total_harga'], 0, ',', '.');
                        $pesanWaAntar = "Halo Kak *" . ($item['nama_pelanggan'] ?? 'Pelanggan') . "*, cucian Anda (*" . $item['kode_invoice'] . "*) sudah selesai dan sedang dalam perjalanan diantar kurir *Laundry Nasywa*.";
                        $urlWaAntar   = $buatLinkWa($item['wa_pelanggan'] ?? '', $pesanWaAntar);
                    ?>
                    <article class="detail-card">
                        <div class="history-top">
                            <span class="history-invoice"><?= esc((string) $item['kode_invoice']); ?></span>
                            <span class="badge-status"><?= esc((string) $item['status_pesanan']); ?></span>
                        </div>

                        <div class="info-row">
                            <span>Pelanggan</span>
                            <strong><?= esc((string) ($item['nama_pelanggan'] ?? 'Pelanggan')); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Alamat Antar</span>
                            <strong><?= esc((string) $item['alamat_pickup']); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Metode Bayar</span>
                            <strong><?= esc((string) $item['metode_bayar']); ?></strong>
                        </div>

                        <!-- Kotak Pengingat Tagihan COD / Status QRIS untuk Kurir -->
                        <?php if ($isCod) : ?>
                            <div class="alert-box alert-error" style="margin:8px 0;">
                                💵 <strong>Tagih Tunai (COD): <?= $totalTagihan; ?></strong><br>
                                Pastikan menerima uang tunai sesuai nominal sebelum menyerahkan cucian.
                            </div>
                        <?php else : ?>
                            <div class="alert-box alert-info-pastel" style="margin:8px 0;">
                                📱 <strong>Pembayaran QRIS (<?= $totalTagihan; ?>):</strong>
                                <?= !empty($item['bukti_bayar']) ? 'Bukti bayar sudah diunggah pelanggan.' : 'Belum ada bukti transfer QRIS.'; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Tombol Navigasi Google Maps & Chat WhatsApp Pelanggan -->
                        <div class="action-links-row">
                            <?php if (!empty($item['titik_maps'])) : ?>
                                <a href="<?= esc((string) $item['titik_maps']); ?>" target="_blank" rel="noopener noreferrer" class="btn-maps-kurir">
                                    📍 Buka Google Maps
                                </a>
                            <?php else : ?>
                                <a href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode((string) $item['alamat_pickup']); ?>" target="_blank" rel="noopener noreferrer" class="btn-maps-kurir">
                                    🔍 Cari Alamat di Maps
                                </a>
                            <?php endif; ?>

                            <?php if ($urlWaAntar !== '') : ?>
                                <a href="<?= esc($urlWaAntar); ?>" target="_blank" rel="noopener noreferrer" class="btn-wa-kurir">
                                    💬 Chat WA Pelanggan
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Form Wajib Unggah Foto Bukti Pengantaran -->
                        <form action="<?= base_url('kurir/antar/' . (int) $item['id']); ?>" method="post" enctype="multipart/form-data" class="upload-evidence-box">
                            <?= csrf_field(); ?>
                            <div class="profile-field" style="margin-bottom:8px;">
                                <label for="foto_antar_<?= (int) $item['id']; ?>">
                                    📸 Foto Bukti Serah Terima Cucian (Wajib)
                                </label>
                                <input type="file" id="foto_antar_<?= (int) $item['id']; ?>" name="foto_antar" accept="image/*" capture="environment" required>
                            </div>
                            <button type="submit" class="btn-purple-full" style="margin-top:4px;background:#16a34a;">
                                🎉 Selesaikan Pengantaran
                            </button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="detail-card" style="text-align:center;padding:28px 16px;">
                    <div style="font-size:34px;margin-bottom:8px;">🧺</div>
                    <h3 style="border:none;margin-bottom:6px;">Belum Ada Cucian Siap Diantar</h3>
                    <p style="font-size:13px;color:#6b7280;margin:0;">
                        Pesanan yang sudah selesai diproses oleh Admin akan muncul otomatis di tab ini.
                    </p>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Script ringan untuk berpindah antara Tab Ambil dan Tab Antar -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabButtons = document.querySelectorAll('.kurir-tab-btn');
            const panelAmbil = document.getElementById('panelAmbil');
            const panelAntar = document.getElementById('panelAntar');

            tabButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    tabButtons.forEach(function (b) { b.classList.remove('active'); });
                    this.classList.add('active');

                    const target = this.getAttribute('data-tab');
                    if (target === 'panelAntar') {
                        panelAmbil.hidden = true;
                        panelAntar.hidden = false;
                    } else {
                        panelAmbil.hidden = false;
                        panelAntar.hidden = true;
                    }
                });
            });
        });
    </script>
</body>
</html>