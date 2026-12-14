<!-- Variabel di bawah ini dipanggil dari app/Controllers/User.php -->
<?php
/**
 * Dokumentasi variabel yang dikirim dari Controller User ke view home.php:
 *
 * @var string     $nama_user      Nama pengguna diambil dari Controller/User.php
 * @var array      $layanan_kiloan Daftar layanan kiloan diambil dari Controller/User.php
 * @var array      $layanan_satuan Daftar layanan satuan diambil dari Controller/User.php
 * @var array|null $pesanan_aktif  Data pesanan aktif diambil dari Controller/User.php
 */

// Besaran biaya tambahan layanan Kilat (Rp 2.500), sedangkan Reguler tidak ada tambahan (Rp 0)
$biayaTambahanKilat = 2500;

// Menyusun daftar harga dasar per nama layanan (mengambil nilai reguler/dasar agar kilat selalu +Rp 2.500)
$acuanHargaKiloan = [];
foreach ($layanan_kiloan as $item) {
    $kunci = strtolower(trim((string) ($item['nama_layanan'] ?? '')));
    $harga = (int) ($item['harga'] ?? 0);

    // Simpan harga jika belum tercatat atau jika kecepatan baris ini adalah 'reguler'
    if (!isset($acuanHargaKiloan[$kunci]) || strtolower((string) ($item['kecepatan'] ?? '')) === 'reguler') {
        $acuanHargaKiloan[$kunci] = $harga;
    }
}

$acuanHargaSatuan = [];
foreach ($layanan_satuan as $item) {
    $kunci = strtolower(trim((string) ($item['nama_layanan'] ?? '')));
    $harga = (int) ($item['harga'] ?? 0);

    // Simpan harga jika belum tercatat atau jika kecepatan baris ini adalah 'reguler'
    if (!isset($acuanHargaSatuan[$kunci]) || strtolower((string) ($item['kecepatan'] ?? '')) === 'reguler') {
        $acuanHargaSatuan[$kunci] = $harga;
    }
}

// Helper untuk menghitung harga tampil:
// - 'reguler': harga normal tanpa tambahan (+ Rp 0)
// - 'kilat': harga dasar + Rp 2.500
$hitungHargaTampil = static function (array $item, string $modeKecepatan, array $daftarAcuanHarga, int $tambahanKilat): int {
    $kunciNama  = strtolower(trim((string) ($item['nama_layanan'] ?? '')));
    $hargaItem  = (int) ($item['harga'] ?? 0);
    $hargaDasar = $daftarAcuanHarga[$kunciNama] ?? $hargaItem;

    // Jika mode kilat, selalu ambil harga dasar layanan lalu tambah Rp 2.500
    if (strtolower($modeKecepatan) === 'kilat') {
        return $hargaDasar + $tambahanKilat;
    }

    // Jika mode reguler, kembalikan harga dasar/normal
    return $hargaDasar;
};

// Kelompokkan layanan Kiloan berdasarkan kecepatan (Reguler vs Kilat)
$kiloanReguler = array_filter($layanan_kiloan, fn($item) => strtolower((string) ($item['kecepatan'] ?? '')) === 'reguler');
$kiloanKilat   = array_filter($layanan_kiloan, fn($item) => strtolower((string) ($item['kecepatan'] ?? '')) === 'kilat');

// Jika di database belum ada baris khusus berlabel 'kilat', pakai daftar layanan kiloan yang ada
if (empty($kiloanKilat) && !empty($layanan_kiloan)) {
    $kiloanKilat = $layanan_kiloan;
}

// Pastikan "Setrika Kiloan" selalu muncul di daftar Kilat Kiloan meskipun belum ada di array $layanan_kiloan
$adaSetrikaKilat = false;
foreach ($kiloanKilat as $itemKilat) {
    if (stripos((string) ($itemKilat['nama_layanan'] ?? ''), 'setrika') !== false) {
        $adaSetrikaKilat = true;
        break;
    }
}

if (!$adaSetrikaKilat) {
    // Jika harga dasar "Setrika Kiloan" sudah tercatat di acuan kiloan, pakai itu; jika belum, pakai harga item kiloan pertama atau 0
    $hargaDasarSetrika = $acuanHargaKiloan['setrika kiloan']
        ?? ($acuanHargaKiloan['setrika'] ?? (!empty($acuanHargaKiloan) ? min($acuanHargaKiloan) : 0));

    $kiloanKilat[] = [
        'nama_layanan' => 'Setrika Kiloan',
        'harga'        => $hargaDasarSetrika,
        'satuan'       => 'kg',
        'kecepatan'    => 'kilat',
    ];
}

// Kelompokkan layanan Satuan berdasarkan kecepatan (Reguler vs Kilat)
$satuanReguler = array_filter($layanan_satuan, fn($item) => strtolower((string) ($item['kecepatan'] ?? '')) === 'reguler');
$satuanKilat   = array_filter($layanan_satuan, fn($item) => strtolower((string) ($item['kecepatan'] ?? '')) === 'kilat');

// Jika di database belum ada baris khusus berlabel 'kilat', pakai daftar layanan satuan yang ada
if (empty($satuanKilat) && !empty($layanan_satuan)) {
    $satuanKilat = $layanan_satuan;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Laundry Nasywa</title>
    <link rel="stylesheet" href="<?= base_url('css/home.css'); ?>">
</head>
<!-- Notifikasi Sukses / Error dari Proses Order atau Logout -->
        <?php if (session()->getFlashdata('success')) : ?>
            <div style="background:#dcfce7;color:#166534;padding:12px 14px;border-radius:12px;margin-bottom:14px;font-size:13px;border:1px solid #bbf7d0;">
                ✅ <?= esc((string) session()->getFlashdata('success')); ?>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')) : ?>
            <div style="background:#fee2e2;color:#991b1b;padding:12px 14px;border-radius:12px;margin-bottom:14px;font-size:13px;border:1px solid #fecaca;">
                ⚠️ <?= esc((string) session()->getFlashdata('error')); ?>
            </div>
        <?php endif; ?>
<body>

    <div class="app-container">
        <!-- =============================================================== -->
        <!-- 1. HEADER SAPAAN PENGGUNA & TOMBOL KELUAR                       -->
        <!-- =============================================================== -->
        <header class="home-header">
            <div class="user-greeting">
                <span class="greeting-sub">Selamat datang kembali,</span>
                <h1><?= esc((string) ($nama_user ?? 'Pelanggan')); ?> 👋</h1>
            </div>
            <button type="button" id="btnOpenLogout" class="btn-logout" title="Keluar Akun">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Keluar</span>
            </button>
        </header>

        <!-- Bar Alamat Outlet & Tautan Google Maps -->
        <div class="outlet-location-bar">
            <div class="location-info">
                <span class="loc-pin">📍</span>
                <span>Laundry Nasywa </span>
            </div>
            <a href="https://maps.app.goo.gl/KbnzJ5TZ9BXVWxKXA?g_st=ac" target="_blank" rel="noopener" class="btn-maps-mini">
                Google Maps
            </a>
        </div>

        <!-- =============================================================== -->
        <!-- 2. KARTU STATUS PESANAN AKTIF (JIKA PELANGGAN SEDANG ORDER)     -->
        <!-- =============================================================== -->
        <?php if (!empty($pesanan_aktif)) : ?>
            <section class="active-order-card">
                <div class="order-card-top">
                    <span class="badge-status"><?= esc($pesanan_aktif['status_pesanan']); ?></span>
                    <span class="invoice-code"><?= esc($pesanan_aktif['kode_invoice']); ?></span>
                </div>
                <p class="order-card-desc">
                    Jadwal Jemput: <strong><?= esc($pesanan_aktif['tanggal_pickup']); ?></strong> (<?= esc($pesanan_aktif['jam_pickup']); ?>)
                </p>
                <a href="<?= base_url('user/detail/' . $pesanan_aktif['id']); ?>" class="link-detail">
                    Lihat Detail & Pembayaran →
                </a>
            </section>
        <?php endif; ?>

        <!-- =============================================================== -->
        <!-- 3. BANNER UTAMA & TOMBOL MULAI PESAN (TERKONEKSI STATUS OUTLET) -->
        <!-- =============================================================== -->
        <?php $bolehOrder = (bool) ($status_outlet['boleh_order'] ?? true); ?>
        <section class="hero-banner">
            <div class="hero-text">
                <?php if ($bolehOrder) : ?>
                    <h2>Cucian Menumpuk?</h2>
                    <p>Kurir kami siap menjemput ke depan pintu rumah Anda hari ini.</p>
                    <a href="<?= base_url('user/order'); ?>" class="btn-order-now">
                        + Buat Pesanan Baru
                    </a>
                <?php else : ?>
                    <h2><?= ($status_outlet['kode'] ?? '') === 'penuh' ? 'Kuota Laundry Penuh' : 'Outlet Sedang Tutup'; ?></h2>
                    <p><?= esc((string) ($status_outlet['pesan'] ?? 'Pesanan sementara ditutup.')); ?></p>
                    <span class="btn-order-now" style="background:#9ca3af;cursor:not-allowed;opacity:0.85;">
                        ⛔ Pemesanan Ditutup Sementara
                    </span>
                <?php endif; ?>
            </div>
            <div class="hero-icon"><?= $bolehOrder ? '🧺' : '🔒'; ?></div>
        </section>
        
        <!-- =============================================================== -->
        <!-- 4. DAFTAR LAYANAN & HARGA (SATU KOTAK PER KATEGORI SESUAI UI)   -->
        <!-- =============================================================== -->
        <section class="service-section">
            <div class="section-header">
                <h3>Daftar Layanan & Harga</h3>
            </div>

            <!-- KOTAK 1: LAUNDRY KILOAN -->
            <div class="price-box">
                <div class="speed-header">
                    <div class="speed-title-group">
                        <span class="category-tag">KILOAN</span>
                        <span class="speed-label">KECEPATAN</span>
                    </div>
                    <div class="speed-pills">
                        <!-- Tombol pil Reguler: harga normal (+ Rp 0) -->
                        <button type="button" class="pill-btn active" data-group="kiloan" data-target="kiloan-reguler" aria-pressed="true">
                            <span class="pill-main">Reguler</span>
                            <span class="pill-sub">3 Hari • +Rp0</span>
                        </button>
                        <!-- Tombol pil Kilat: harga dasar + Rp 2.500 -->
                        <button type="button" class="pill-btn" data-group="kiloan" data-target="kiloan-kilat" aria-pressed="false">
                            <span class="pill-main">Kilat</span>
                            <span class="pill-sub">1 Hari • +Rp2.500</span>
                        </button>
                    </div>
                </div>

                <!-- Isi Kiloan Reguler (harga normal tanpa tambahan, tetap memakai satuan /kg) -->
                <div id="kiloan-reguler" class="price-list active" data-group-list="kiloan">
                    <?php if (!empty($kiloanReguler)) : ?>
                        <?php foreach ($kiloanReguler as $item) : ?>
                            <?php $hargaReguler = $hitungHargaTampil($item, 'reguler', $acuanHargaKiloan, $biayaTambahanKilat); ?>
                            <div class="price-row">
                                <span class="service-name"><?= esc($item['nama_layanan']); ?></span>
                                <div class="service-cost">
                                    <span class="cost-value">Rp<?= number_format($hargaReguler, 0, ',', '.'); ?></span>
                                    <span class="cost-unit">/<?= esc($item['satuan']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p class="empty-state">Belum ada data layanan kiloan reguler.</p>
                    <?php endif; ?>
                </div>

                <!-- Isi Kiloan Kilat (harga dasar + Rp 2.500, tetap memakai satuan /kg) -->
                <div id="kiloan-kilat" class="price-list" data-group-list="kiloan">
                    <?php if (!empty($kiloanKilat)) : ?>
                        <?php foreach ($kiloanKilat as $item) : ?>
                            <?php $hargaKilat = $hitungHargaTampil($item, 'kilat', $acuanHargaKiloan, $biayaTambahanKilat); ?>
                            <div class="price-row">
                                <div class="service-name-wrap">
                                    <span class="service-name"><?= esc($item['nama_layanan']); ?></span>
                                    <span class="speed-badge-kilat">+Rp2.500 Kilat</span>
                                </div>
                                <div class="service-cost">
                                    <span class="cost-value">Rp<?= number_format($hargaKilat, 0, ',', '.'); ?></span>
                                    <span class="cost-unit">/<?= esc($item['satuan']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p class="empty-state">Paket kiloan kilat belum tersedia.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- KOTAK 2: CUCI SATUAN -->
            <div class="price-box">
                <div class="speed-header">
                    <div class="speed-title-group">
                        <span class="category-tag">SATUAN</span>
                        <span class="speed-label">KECEPATAN</span>
                    </div>
                    <div class="speed-pills">
                        <!-- Tombol pil Satuan Reguler: harga normal (+ Rp 0) -->
                        <button type="button" class="pill-btn active" data-group="satuan" data-target="satuan-reguler" aria-pressed="true">
                            <span class="pill-main">Reguler</span>
                            <span class="pill-sub">3 Hari • +Rp0</span>
                        </button>
                        <!-- Tombol pil Satuan Kilat: harga dasar + Rp 2.500 -->
                        <button type="button" class="pill-btn" data-group="satuan" data-target="satuan-kilat" aria-pressed="false">
                            <span class="pill-main">Kilat</span>
                            <span class="pill-sub">1 Hari • +Rp2.500</span>
                        </button>
                    </div>
                </div>

                <!-- Isi Satuan Reguler (harga normal tanpa tambahan; akhiran /kg dihilangkan karena item satuan) -->
                <div id="satuan-reguler" class="price-list active" data-group-list="satuan">
                    <?php if (!empty($satuanReguler)) : ?>
                        <?php foreach ($satuanReguler as $item) : ?>
                            <?php $hargaReguler = $hitungHargaTampil($item, 'reguler', $acuanHargaSatuan, $biayaTambahanKilat); ?>
                            <div class="price-row">
                                <span class="service-name"><?= esc($item['nama_layanan']); ?></span>
                                <div class="service-cost">
                                    <span class="cost-value">Rp<?= number_format($hargaReguler, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p class="empty-state">Belum ada data layanan satuan reguler.</p>
                    <?php endif; ?>
                </div>

                <!-- Isi Satuan Kilat (harga dasar + Rp 2.500; akhiran /kg dihilangkan karena item satuan) -->
                <div id="satuan-kilat" class="price-list" data-group-list="satuan">
                    <?php if (!empty($satuanKilat)) : ?>
                        <?php foreach ($satuanKilat as $item) : ?>
                            <?php $hargaKilat = $hitungHargaTampil($item, 'kilat', $acuanHargaSatuan, $biayaTambahanKilat); ?>
                            <div class="price-row">
                                <div class="service-name-wrap">
                                    <span class="service-name"><?= esc($item['nama_layanan']); ?></span>
                                    <span class="speed-badge-kilat">+Rp2.500 Kilat</span>
                                </div>
                                <div class="service-cost">
                                    <span class="cost-value">Rp<?= number_format($hargaKilat, 0, ',', '.'); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <p class="empty-state">Paket satuan kilat belum tersedia.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- =============================================================== -->
        <!-- 5. BILAH NAVIGASI BAWAH (BOTTOM NAVIGATION BAR)                 -->
        <!-- =============================================================== -->
        <nav class="bottom-nav">
            <a href="<?= base_url('user/home'); ?>" class="nav-item active">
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
            <a href="<?= base_url('user/profil'); ?>" class="nav-item">
                <span class="nav-icon">👤</span>
                <span class="nav-label">Profil</span>
            </a>
        </nav>
    </div>

    <!-- =================================================================== -->
    <!-- 6. MODAL KONFIRMASI KELUAR MODERN (PENGGANTI POPUP BAWAAN BROWSER)  -->
    <!-- =================================================================== -->
    <div id="logoutModal" class="modal-overlay">
        <div class="modal-card">
            <div class="modal-icon">👋</div>
            <h3>Keluar dari Akun?</h3>
            <p>Anda harus masuk kembali menggunakan email atau nomor WhatsApp untuk mengakses pesanan Anda.</p>
            <div class="modal-actions">
                <button type="button" id="btnCancelLogout" class="btn-modal-cancel">Batal</button>
                <a href="<?= base_url('auth/logout'); ?>" class="btn-modal-confirm">Ya, Keluar</a>
            </div>
        </div>
    </div>

    <script src="<?= base_url('js/home.js'); ?>"></script>
</body>
</html>