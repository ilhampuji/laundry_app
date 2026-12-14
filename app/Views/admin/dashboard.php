<?php
/**
 * Dokumentasi variabel dari Controller Admin::dashboard():
 *
 * @var string $nama_petugas      Nama Admin atau Super Admin yang login
 * @var string $role_petugas      Peran aktif ('admin' atau 'super_admin')
 * @var bool   $is_super_admin    True jika Super Admin
 * @var array  $pengaturan_outlet Data status & jam kerja dari tabel pengaturan_outlet
 * @var array  $antrean_timbang   Daftar pesanan menunggu penjemputan / ditimbang
 * @var array  $sedang_dicuci     Daftar pesanan berstatus 'Sedang Dicuci'
 * @var array  $siap_dan_selesai  Daftar pesanan berstatus 'Siap Diantar' & 'Selesai'
 * @var string $tgl_mulai         Filter tanggal awal monitoring web (YYYY-MM-DD)
 * @var string $tgl_akhir         Filter tanggal akhir monitoring web (YYYY-MM-DD)
 * @var array  $monitoring_web    Daftar pesanan khusus web dalam rentang tanggal
 * @var array  $ringkasan_web     Statistik total pesanan, pelanggan unik, & omzet web
 * @var array  $daftar_staf       Daftar akun 'admin' dan 'kurir' (khusus Super Admin)
 */

// Menentukan tab yang sedang aktif dari parameter URL (?tab=...)
$tabValid   = ['timbang', 'proses', 'riwayat', 'outlet', 'monitor', 'akun'];
$tabRequest = (string) ($_GET['tab'] ?? 'timbang');
$tabAktif   = in_array($tabRequest, $tabValid, true) ? $tabRequest : 'timbang';

// Jika role bukan super_admin mencoba membuka tab khusus super_admin, arahkan ke 'timbang'
if (!$is_super_admin && in_array($tabAktif, ['monitor', 'akun'], true)) {
    $tabAktif = 'timbang';
}

$statusOutletSaatIni = strtolower((string) ($pengaturan_outlet['status_operasional'] ?? 'buka'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_super_admin ? 'Super Admin' : 'Admin Outlet'; ?> - Laundry Nasywa</title>
    <link rel="stylesheet" href="<?= base_url('css/home.css'); ?>">
    <link rel="stylesheet" href="<?= base_url('css/user-pages.css'); ?>">
    <style>
        .admin-tabs-scroll {
            display: flex;
            gap: 6px;
            overflow-x: auto;
            background: #f3e8ff;
            padding: 6px;
            border-radius: 14px;
            margin-bottom: 16px;
            border: 1px solid #e9d5ff;
        }
        .admin-tab-btn {
            flex: 0 0 auto;
            padding: 9px 12px;
            border: none;
            border-radius: 10px;
            background: transparent;
            color: #5b21b6;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .admin-tab-btn.active {
            background: #7c3aed;
            color: #ffffff;
            box-shadow: 0 3px 8px rgba(124, 58, 237, 0.25);
        }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            margin-bottom: 14px;
        }
        .kpi-box {
            background: #ffffff;
            border: 1px solid #e9d5ff;
            border-radius: 12px;
            padding: 10px 8px;
            text-align: center;
        }
        .kpi-box span {
            display: block;
            font-size: 11px;
            color: #6b7280;
        }
        .kpi-box strong {
            display: block;
            font-size: 14px;
            color: #5b21b6;
            margin-top: 3px;
        }
        .weight-row {
            background: #faf7ff;
            border: 1px solid #e9d5ff;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 8px;
        }
        .weight-input-group {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 6px;
        }
        .weight-input-group input {
            flex: 1;
            padding: 8px 10px;
            border: 1px solid #c084fc;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
        }
        .status-pill-buka { background: #dcfce7; color: #166534; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .status-pill-penuh { background: #fef3c7; color: #92400e; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .status-pill-tutup { background: #fee2e2; color: #991b1b; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
    </style>
</head>
<body>
    <div class="app-container" style="padding-bottom: 50px;">
        <!-- =============================================================== -->
        <!-- 1. HEADER ADMIN / SUPER ADMIN & BADGE STATUS OUTLET             -->
        <!-- =============================================================== -->
        <header class="home-header">
            <div class="user-greeting">
                <span class="greeting-sub">
                    <?= $is_super_admin ? '👑 Panel Super Admin' : '🏪 Panel Admin Outlet'; ?>
                    • <span class="status-pill-<?= esc($statusOutletSaatIni); ?>">Outlet <?= strtoupper(esc($statusOutletSaatIni)); ?></span>
                </span>
                <h1><?= esc($nama_petugas); ?></h1>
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

        <!-- Kotak Tombol WhatsApp Tagihan Otomatis / Cadangan Manual Setelah Menimbang -->
        <?php if (session()->getFlashdata('wa_fallback_url')) : ?>
            <div class="detail-card" style="border: 2px solid #22c55e; background: #f0fdf4;">
                <h3 style="color:#15803d;border-color:#bbf7d0;">📲 Kirim Notifikasi Tagihan ke WhatsApp Pelanggan</h3>
                <?php if (session()->getFlashdata('wa_fallback_mode') === 'manual_needed') : ?>
                    <p style="font-size:12px;color:#166534;margin:0 0 8px;">
                        Info API: <?= esc((string) session()->getFlashdata('wa_api_note')); ?>. Silakan klik tombol hijau di bawah agar pesan rincian berat, total tagihan, & link QRIS langsung terbuka di WhatsApp:
                    </p>
                <?php endif; ?>
                <a href="<?= esc((string) session()->getFlashdata('wa_fallback_url')); ?>" target="_blank" rel="noopener noreferrer" class="btn-wa-full" style="margin-top:4px;">
                    💬 Buka WhatsApp & Kirim Tagihan Sekarang
                </a>
            </div>
        <?php endif; ?>

        <!-- =============================================================== -->
        <!-- 2. NAVIGASI TAB ADMIN & SUPER ADMIN                             -->
        <!-- =============================================================== -->
        <nav class="admin-tabs-scroll" role="tablist">
            <button type="button" class="admin-tab-btn <?= $tabAktif === 'timbang' ? 'active' : ''; ?>" data-tab="tabTimbang">
                ⚖️ Timbang (<?= count($antrean_timbang); ?>)
            </button>
            <button type="button" class="admin-tab-btn <?= $tabAktif === 'proses' ? 'active' : ''; ?>" data-tab="tabProses">
                🧺 Proses & QRIS (<?= count($sedang_dicuci); ?>)
            </button>
            <button type="button" class="admin-tab-btn <?= $tabAktif === 'riwayat' ? 'active' : ''; ?>" data-tab="tabRiwayat">
                🚚 Siap Antar / Selesai (<?= count($siap_dan_selesai); ?>)
            </button>
            <button type="button" class="admin-tab-btn <?= $tabAktif === 'outlet' ? 'active' : ''; ?>" data-tab="tabOutlet">
                🏪 Buka/Tutup
            </button>
            <?php if ($is_super_admin) : ?>
                <button type="button" class="admin-tab-btn <?= $tabAktif === 'monitor' ? 'active' : ''; ?>" data-tab="tabMonitor">
                    📊 Monitor Web
                </button>
                <button type="button" class="admin-tab-btn <?= $tabAktif === 'akun' ? 'active' : ''; ?>" data-tab="tabAkun">
                    👥 Akun Staf
                </button>
            <?php endif; ?>
        </nav>

        <!-- =============================================================== -->
        <!-- TAB 1: ANTREAN TIMBANGAN & HITUNG TOTAL TAGIHAN                 -->
        <!-- =============================================================== -->
        <section id="tabTimbang" class="admin-panel" <?= $tabAktif === 'timbang' ? '' : 'hidden'; ?>>
            <?php if (!empty($antrean_timbang)) : ?>
                <?php foreach ($antrean_timbang as $p) : ?>
                    <article class="detail-card">
                        <div class="history-top">
                            <span class="history-invoice"><?= esc((string) $p['kode_invoice']); ?></span>
                            <span class="badge-status"><?= esc((string) $p['status_pesanan']); ?></span>
                        </div>

                        <div class="info-row">
                            <span>Pelanggan</span>
                            <strong><?= esc((string) ($p['nama_pelanggan'] ?? 'Pelanggan')); ?> (<?= esc((string) ($p['wa_pelanggan'] ?? '-')); ?>)</strong>
                        </div>
                        <div class="info-row">
                            <span>Metode Bayar</span>
                            <strong><?= esc((string) $p['metode_bayar']); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Ongkir + Biaya Kilat</span>
                            <strong>Rp <?= number_format((int) $p['ongkir'] + (int) $p['biaya_layanan'], 0, ',', '.'); ?></strong>
                        </div>
                        <?php if (!empty($p['catatan_khusus'])) : ?>
                            <div class="info-row">
                                <span>Catatan</span>
                                <strong><?= esc((string) $p['catatan_khusus']); ?></strong>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($p['foto_jemput'])) : ?>
                            <div style="margin:8px 0;">
                                <a href="<?= base_url(esc((string) $p['foto_jemput'])); ?>" target="_blank" rel="noopener noreferrer" class="btn-outline-maps">
                                    📸 Lihat Foto Bukti Jemput Kurir ↗
                                </a>
                            </div>
                        <?php endif; ?>

                        <!-- Form Input Berat Aktual & Foto Timbangan -->
                        <form action="<?= base_url('admin/timbang/' . (int) $p['id']); ?>" method="post" enctype="multipart/form-data" style="margin-top:10px;">
                            <?= csrf_field(); ?>

                            <?php foreach ($p['items'] as $item) : ?>
                                <div class="weight-row">
                                    <div style="font-size:13px;font-weight:700;color:#1f2937;">
                                        <?= esc((string) ($item['nama_layanan'] ?? 'Layanan')); ?>
                                    </div>
                                    <div style="font-size:11px;color:#6b7280;">
                                        Tarif: Rp <?= number_format((int) ($item['harga'] ?? 0), 0, ',', '.'); ?> / <?= esc((string) ($item['satuan'] ?? 'kg')); ?>
                                        • <?= (int) $item['jumlah_kantong']; ?> kantong
                                    </div>
                                    <div class="weight-input-group">
                                        <input
                                            type="number"
                                            step="0.1"
                                            min="0.1"
                                            max="500"
                                            name="berat[<?= (int) $item['id']; ?>]"
                                            value="<?= $item['berat_aktual'] !== null ? esc((string) $item['berat_aktual']) : ''; ?>"
                                            placeholder="Masukkan berat/jumlah aktual"
                                            required
                                        >
                                        <span style="font-size:12px;font-weight:700;color:#5b21b6;">
                                            <?= esc((string) ($item['satuan'] ?? 'kg')); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <div class="profile-field" style="margin-top:10px;">
                                <label for="foto_timbangan_<?= (int) $p['id']; ?>">📸 Foto Bukti Timbangan (Opsional)</label>
                                <input type="file" id="foto_timbangan_<?= (int) $p['id']; ?>" name="foto_timbangan" accept="image/*" capture="environment">
                            </div>

                            <button type="submit" class="btn-purple-full">
                                💾 Simpan Timbangan, Hitung Total & Siapkan WA
                            </button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="detail-card" style="text-align:center;padding:28px 16px;">
                    <div style="font-size:34px;margin-bottom:8px;">⚖️</div>
                    <h3 style="border:none;margin-bottom:6px;">Antrean Timbangan Kosong</h3>
                    <p style="font-size:13px;color:#6b7280;margin:0;">Belum ada cucian baru yang menunggu ditimbang.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- =============================================================== -->
        <!-- TAB 2: SEDANG DICUCI & VERIFIKASI BUKTI PEMBAYARAN QRIS         -->
        <!-- =============================================================== -->
        <section id="tabProses" class="admin-panel" <?= $tabAktif === 'proses' ? '' : 'hidden'; ?>>
            <?php if (!empty($sedang_dicuci)) : ?>
                <?php foreach ($sedang_dicuci as $p) : ?>
                    <?php
                        $isQris       = (($p['metode_bayar'] ?? '') === 'QRIS');
                        $totalTagihan = 'Rp ' . number_format((int) $p['total_harga'], 0, ',', '.');
                    ?>
                    <article class="detail-card">
                        <div class="history-top">
                            <span class="history-invoice"><?= esc((string) $p['kode_invoice']); ?></span>
                            <span class="badge-status"><?= esc((string) $p['status_pesanan']); ?></span>
                        </div>

                        <div class="info-row">
                            <span>Pelanggan</span>
                            <strong><?= esc((string) ($p['nama_pelanggan'] ?? 'Pelanggan')); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Total Tagihan Final</span>
                            <strong style="color:#7c3aed;font-size:15px;"><?= $totalTagihan; ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Metode Bayar</span>
                            <strong><?= esc((string) $p['metode_bayar']); ?></strong>
                        </div>

                        <!-- Rincian Berat Hasil Timbangan -->
                        <?php foreach ($p['items'] as $item) : ?>
                            <div class="item-line">
                                <span><?= esc((string) ($item['nama_layanan'] ?? 'Layanan')); ?> (<?= esc((string) ($item['berat_aktual'] ?? '0')); ?> <?= esc((string) ($item['satuan'] ?? 'kg')); ?>)</span>
                                <strong>Rp <?= number_format((int) $item['subtotal'], 0, ',', '.'); ?></strong>
                            </div>
                        <?php endforeach; ?>

                        <!-- Status & Pratinjau Bukti Pembayaran QRIS -->
                        <?php if ($isQris) : ?>
                            <?php if (!empty($p['bukti_bayar'])) : ?>
                                <div class="alert-box alert-success" style="margin-top:10px;">
                                    ✅ <strong>Bukti Transfer QRIS Sudah Diunggah Pelanggan:</strong>
                                    <div style="text-align:center;margin-top:6px;">
                                        <a href="<?= base_url(esc((string) $p['bukti_bayar'])); ?>" target="_blank" rel="noopener noreferrer">
                                            <img src="<?= base_url(esc((string) $p['bukti_bayar'])); ?>" alt="Bukti QRIS" class="bukti-preview">
                                        </a>
                                    </div>
                                </div>
                            <?php else : ?>
                                <div class="alert-box alert-error" style="margin-top:10px;">
                                    ⏳ Pelanggan memilih <strong>QRIS</strong>, namun belum mengunggah foto bukti transfer.
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <!-- Tombol Selesaikan Cucian -> Kirim ke Tab Antar Kurir -->
                        <form action="<?= base_url('admin/status/' . (int) $p['id']); ?>" method="post" style="margin-top:10px;">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="status_pesanan" value="Siap Diantar">
                            <button type="submit" class="btn-purple-full" style="background:#16a34a;">
                                🚚 Tandai Siap Diantar (Kirim ke Kurir)
                            </button>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="detail-card" style="text-align:center;padding:28px 16px;">
                    <div style="font-size:34px;margin-bottom:8px;">🧺</div>
                    <h3 style="border:none;margin-bottom:6px;">Tidak Ada Cucian Sedang Diproses</h3>
                    <p style="font-size:13px;color:#6b7280;margin:0;">Cucian yang sudah ditimbang akan tampil di halaman ini.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- =============================================================== -->
        <!-- TAB 3: PANTAUAN SIAP DIANTAR & RIWAYAT SELESAI                  -->
        <!-- =============================================================== -->
        <section id="tabRiwayat" class="admin-panel" <?= $tabAktif === 'riwayat' ? '' : 'hidden'; ?>>
            <?php if (!empty($siap_dan_selesai)) : ?>
                <?php foreach ($siap_dan_selesai as $p) : ?>
                    <article class="history-card">
                        <div class="history-top">
                            <span class="history-invoice"><?= esc((string) $p['kode_invoice']); ?></span>
                            <span class="badge-status"><?= esc((string) $p['status_pesanan']); ?></span>
                        </div>
                        <div class="history-meta">
                            👤 <?= esc((string) ($p['nama_pelanggan'] ?? 'Pelanggan')); ?> • 💳 <?= esc((string) $p['metode_bayar']); ?>
                        </div>
                        <div class="history-bottom">
                            <strong style="color:#7c3aed;">Rp <?= number_format((int) $p['total_harga'], 0, ',', '.'); ?></strong>
                            <?php if (!empty($p['foto_antar'])) : ?>
                                <a href="<?= base_url(esc((string) $p['foto_antar'])); ?>" target="_blank" rel="noopener noreferrer" class="btn-outline-maps">
                                    Foto Serah Terima ↗
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="detail-card" style="text-align:center;padding:28px 16px;">
                    <p style="font-size:13px;color:#6b7280;margin:0;">Belum ada data cucian siap antar maupun selesai.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- =============================================================== -->
        <!-- TAB 4: KONTROL BUKA / PENUH / TUTUP & JAM KERJA OUTLET          -->
        <!-- =============================================================== -->
        <section id="tabOutlet" class="admin-panel" <?= $tabAktif === 'outlet' ? '' : 'hidden'; ?>>
            <div class="detail-card">
                <h3>Kontrol Operasional Outlet</h3>
                <p style="font-size:12px;color:#6b7280;margin-top:0;line-height:1.5;">
                    Atur status penerimaan order pelanggan di aplikasi web. Jika dipilih <strong>Penuh</strong> atau <strong>Tutup</strong>, pelanggan tidak dapat membuat pesanan baru hingga status dibuka kembali.
                </p>

                <form action="<?= base_url('admin/outlet/update'); ?>" method="post">
                    <?= csrf_field(); ?>

                    <div class="profile-field">
                        <label for="status_operasional">Status Penerimaan Pesanan</label>
                        <select id="status_operasional" name="status_operasional" style="width:100%;padding:10px 12px;border:1px solid #d8b4fe;border-radius:10px;background:#fdfaff;font-size:13px;font-weight:600;">
                            <option value="buka" <?= $statusOutletSaatIni === 'buka' ? 'selected' : ''; ?>>🟢 BUKA (Terima Pesanan Sesuai Jam Kerja)</option>
                            <option value="penuh" <?= $statusOutletSaatIni === 'penuh' ? 'selected' : ''; ?>>🟡 PENUH (Kuota Cucian Penuh Sementara)</option>
                            <option value="tutup" <?= $statusOutletSaatIni === 'tutup' ? 'selected' : ''; ?>>🔴 TUTUP (Outlet Sedang Tutup)</option>
                        </select>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <div class="profile-field">
                            <label for="jam_buka">Jam Buka (WIB)</label>
                            <input type="time" id="jam_buka" name="jam_buka" value="<?= esc((string) ($pengaturan_outlet['jam_buka'] ?? '08:00')); ?>" required>
                        </div>
                        <div class="profile-field">
                            <label for="jam_tutup">Jam Tutup (WIB)</label>
                            <input type="time" id="jam_tutup" name="jam_tutup" value="<?= esc((string) ($pengaturan_outlet['jam_tutup'] ?? '20:00')); ?>" required>
                        </div>
                    </div>

                    <button type="submit" class="btn-purple-full">Simpan Pengaturan Outlet</button>
                </form>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- TAB 5 (KHUSUS SUPER ADMIN): MONITORING PELANGGAN & ORDER WEB    -->
        <!-- =============================================================== -->
        <?php if ($is_super_admin) : ?>
            <section id="tabMonitor" class="admin-panel" <?= $tabAktif === 'monitor' ? '' : 'hidden'; ?>>
                <div class="detail-card">
                    <h3>Filter Monitoring Pelanggan Web</h3>
                    <form action="<?= base_url('admin/dashboard'); ?>" method="get">
                        <input type="hidden" name="tab" value="monitor">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                            <div class="profile-field">
                                <label for="tgl_mulai">Dari Tanggal</label>
                                <input type="date" id="tgl_mulai" name="tgl_mulai" value="<?= esc($tgl_mulai); ?>" required>
                            </div>
                            <div class="profile-field">
                                <label for="tgl_akhir">Sampai Tanggal</label>
                                <input type="date" id="tgl_akhir" name="tgl_akhir" value="<?= esc($tgl_akhir); ?>" required>
                            </div>
                        </div>
                        <button type="submit" class="btn-purple-full" style="margin-top:4px;">Tampilkan Laporan Web</button>
                    </form>
                </div>

                <!-- Ringkasan Statistik Khusus Pelanggan Web (Di Luar Walk-In Toko) -->
                <div class="kpi-grid">
                    <div class="kpi-box">
                        <span>Order Web</span>
                        <strong><?= (int) $ringkasan_web['total_pesanan']; ?>x</strong>
                    </div>
                    <div class="kpi-box">
                        <span>Pelanggan Web</span>
                        <strong><?= (int) $ringkasan_web['total_pelanggan']; ?> Orang</strong>
                    </div>
                    <div class="kpi-box">
                        <span>Omzet Web</span>
                        <strong>Rp <?= number_format((int) $ringkasan_web['total_omzet'], 0, ',', '.'); ?></strong>
                    </div>
                </div>

                <?php if (!empty($monitoring_web)) : ?>
                    <?php foreach ($monitoring_web as $m) : ?>
                        <article class="history-card">
                            <div class="history-top">
                                <span class="history-invoice"><?= esc((string) $m['kode_invoice']); ?></span>
                                <span class="badge-status"><?= esc((string) $m['status_pesanan']); ?></span>
                            </div>
                            <div class="history-meta">
                                👤 <strong><?= esc((string) ($m['nama_pelanggan'] ?? 'Pelanggan')); ?></strong> • 📅 <?= esc((string) $m['tanggal_pickup']); ?>
                            </div>
                            <div class="history-bottom">
                                <span style="font-size:12px;color:#6b7280;"><?= esc((string) $m['metode_bayar']); ?></span>
                                <strong style="color:#7c3aed;">Rp <?= number_format((int) $m['total_harga'], 0, ',', '.'); ?></strong>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else : ?>
                    <div class="detail-card" style="text-align:center;">
                        <p style="font-size:13px;color:#6b7280;margin:0;">Tidak ada pesanan web pada rentang tanggal tersebut.</p>
                    </div>
                <?php endif; ?>
            </section>

            <!-- =========================================================== -->
            <!-- TAB 6 (KHUSUS SUPER ADMIN): KELOLA AKUN ADMIN & KURIR       -->
            <!-- =========================================================== -->
            <section id="tabAkun" class="admin-panel" <?= $tabAktif === 'akun' ? '' : 'hidden'; ?>>
                <div class="detail-card">
                    <h3>Tambah Akun Admin / Kurir Baru</h3>
                    <form action="<?= base_url('admin/akun/tambah'); ?>" method="post">
                        <?= csrf_field(); ?>

                        <div class="profile-field">
                            <label for="staf_nama">Nama Lengkap</label>
                            <input type="text" id="staf_nama" name="nama" placeholder="Contoh: Budi Santoso" required>
                        </div>

                        <div class="profile-field">
                            <label for="staf_role">Peran (Role)</label>
                            <select id="staf_role" name="role" style="width:100%;padding:10px 12px;border:1px solid #d8b4fe;border-radius:10px;background:#fdfaff;font-size:13px;">
                                <option value="kurir">Kurir (Penjemputan & Pengantaran)</option>
                                <option value="admin">Admin (Penimbangan & Kasir Outlet)</option>
                            </select>
                        </div>

                        <div class="profile-field">
                            <label for="staf_email">Email Login</label>
                            <input type="email" id="staf_email" name="email" placeholder="contoh@laundry.com" required>
                        </div>

                        <div class="profile-field">
                            <label for="staf_wa">Nomor WhatsApp</label>
                            <input type="tel" id="staf_wa" name="no_whatsapp" placeholder="081234567890" required>
                        </div>

                        <div class="profile-field">
                            <label for="staf_pass">Kata Sandi (Minimal 6 karakter)</label>
                            <input type="password" id="staf_pass" name="password" placeholder="Masukkan kata sandi akun" required>
                        </div>

                        <button type="submit" class="btn-purple-full">+ Buat Akun Staf</button>
                    </form>
                </div>

                <!-- Daftar Akun Admin & Kurir Aktif -->
                <div class="detail-card">
                    <h3>Daftar Akun Staf Terdaftar</h3>
                    <?php if (!empty($daftar_staf)) : ?>
                        <?php foreach ($daftar_staf as $staf) : ?>
                            <div class="item-line">
                                <div>
                                    <strong><?= esc((string) $staf['nama']); ?></strong>
                                    <span class="badge-status" style="margin-left:4px;"><?= strtoupper(esc((string) $staf['role'])); ?></span>
                                    <div style="font-size:11px;color:#6b7280;margin-top:2px;">
                                        <?= esc((string) $staf['email']); ?> • <?= esc((string) $staf['no_whatsapp']); ?>
                                    </div>
                                </div>
                                <form action="<?= base_url('admin/akun/hapus/' . (int) $staf['id']); ?>" method="post" onsubmit="return confirm('Hapus akun staf ini?');">
                                    <?= csrf_field(); ?>
                                    <button type="submit" style="background:#fee2e2;color:#b91c1c;border:none;padding:6px 10px;border-radius:8px;font-size:11px;font-weight:700;cursor:pointer;">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p style="font-size:13px;color:#6b7280;margin:0;">Belum ada akun admin atau kurir terdaftar.</p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <!-- Script perpindahan tab Admin & Super Admin -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tabButtons = document.querySelectorAll('.admin-tab-btn');
            const panels     = document.querySelectorAll('.admin-panel');

            tabButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    tabButtons.forEach(function (b) { b.classList.remove('active'); });
                    this.classList.add('active');

                    const targetId = this.getAttribute('data-tab');
                    panels.forEach(function (panel) {
                        panel.hidden = (panel.id !== targetId);
                    });
                });
            });
        });
    </script>
</body>
</html>