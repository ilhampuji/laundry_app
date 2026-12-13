<?php
/**
 * Dokumentasi variabel yang dikirim dari User::order() ke view ini:
 *
 * @var string $nama_user      Nama pelanggan yang sedang login
 * @var string $alamat_default Alamat bawaan pelanggan dari database (jika ada)
 * @var string $no_hp_default  Nomor HP/WA bawaan pelanggan dari database (jika ada)
 * @var array  $daftar_layanan Daftar seluruh layanan laundry dari tabel `layanan`
 * @var int    $ongkos_kirim   Tarif ongkos kirim dasar (opsional dari controller, default Rp 2.000)
 */

// Tarif ongkos kirim dasar dan biaya tambahan kecepatan (Reguler = Rp 0, Kilat = Rp 2.500)
$ongkirDasar      = isset($ongkos_kirim) ? (int) $ongkos_kirim : 2000;
$biayaKilatSatuan = 2500;

// Menyaring daftar nama layanan unik dari $daftar_layanan agar tidak dobel antara baris Reguler & Kilat di dropdown
$daftarBarangUnik = [];
if (!empty($daftar_layanan) && is_array($daftar_layanan)) {
    foreach ($daftar_layanan as $layanan) {
        $namaLayanan = trim((string) ($layanan['nama_layanan'] ?? ''));
        $kunciNama   = strtolower($namaLayanan);

        // Simpan satu kali per nama layanan beserta ID dan kategorinya
        if ($namaLayanan !== '' && !isset($daftarBarangUnik[$kunciNama])) {
            $daftarBarangUnik[$kunciNama] = [
                'id'           => $layanan['id'] ?? '',
                'nama_layanan' => $namaLayanan,
                'kategori'     => (string) ($layanan['kategori'] ?? 'Kiloan'),
            ];
        }
    }
}

// Daftar cadangan (fallback) bila tabel `layanan` masih kosong
if (empty($daftarBarangUnik)) {
    $daftarBarangUnik = [
        'cuci kering'         => ['id' => '', 'nama_layanan' => 'Cuci Kering', 'kategori' => 'Kiloan'],
        'cuci kering setrika' => ['id' => '', 'nama_layanan' => 'Cuci Kering Setrika', 'kategori' => 'Kiloan'],
        'setrika kiloan'      => ['id' => '', 'nama_layanan' => 'Setrika Kiloan', 'kategori' => 'Kiloan'],
        'seprai / bedcover'   => ['id' => '', 'nama_layanan' => 'Seprai / Bedcover', 'kategori' => 'Satuan'],
        'karpet'              => ['id' => '', 'nama_layanan' => 'Karpet', 'kategori' => 'Satuan'],
        'sepatu'              => ['id' => '', 'nama_layanan' => 'Sepatu', 'kategori' => 'Satuan'],
        'tas'                 => ['id' => '', 'nama_layanan' => 'Tas', 'kategori' => 'Satuan'],
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <!-- Viewport agar tampilan responsif dan pas di layar HP/mobile-first -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pesanan - Laundry Nasywa</title>
    <!-- Memanggil file CSS khusus halaman order menggunakan base_url() -->
    <link rel="stylesheet" href="<?= base_url('css/order.css'); ?>">
</head>
<body>

    <!-- Pembungkus utama aplikasi dengan lebar maksimal ala tampilan mobile -->
    <div class="app-container">
        <!-- 1. Header Halaman Order -->
        <header class="order-header">
            <!-- Tombol kembali ke halaman Beranda -->
            <a href="<?= base_url('user/home'); ?>" class="btn-back" title="Kembali ke Beranda">←</a>
            <div class="header-title">
                <h1>Buat Pesanan Baru</h1>
                <p>Isi rincian cucian & jadwal penjemputan</p>
            </div>
        </header>

        <!-- Menampilkan pesan error jika validasi di controller gagal -->
        <?php if (session()->getFlashdata('error')) : ?>
            <div class="alert-error">
                <?= esc(session()->getFlashdata('error')); // esc() mencegah serangan XSS ?>
            </div>
        <?php endif; ?>

        <!-- Form utama pengiriman data order ke rute POST user/simpan-order (enctype multipart untuk unggah foto) -->
        <form action="<?= base_url('user/simpan-order'); ?>" method="post" id="formOrder" enctype="multipart/form-data">
            <!-- Token CSRF wajib pada form POST CodeIgniter 4 untuk keamanan -->
            <?= csrf_field(); ?>

            <!-- =============================================================== -->
            <!-- BAGIAN 1: KERANJANG CUCIAN & PILIH JENIS LAYANAN (TETAP UTUH)     -->
            <!-- =============================================================== -->
            <section class="form-card section-step-1">
                <div class="card-head">
                    <h3>1. Detail Cucian & Layanan</h3>
                </div>

                <!-- KOTAK A: KERANJANG CUCIAN (BISA MENAMPUNG LEBIH DARI 1 LAYANAN) -->
                <div class="sub-box cart-box">
                    <div class="cart-head">
                        <div class="cart-head-left">
                            <span class="cart-icon" aria-hidden="true">🛍️</span>
                            <span class="cart-heading">Keranjang cucian</span>
                        </div>
                        <!-- Status jumlah item di keranjang (diubah otomatis oleh order.js) -->
                        <span id="cartStatusBadge" class="cart-badge-empty">KOSONG</span>
                    </div>

                    <!-- Pesan informasi saat keranjang belum berisi item -->
                    <div id="cartEmptyState" class="cart-empty-text">
                        Belum ada layanan. Pilih layanan di kotak bawah, lalu klik <strong>+ Masukkan ke keranjang</strong>. Bisa lebih dari satu layanan.
                    </div>

                    <!-- Wadah daftar item yang sudah dimasukkan ke keranjang (diisi dinamis oleh order.js) -->
                    <div id="cartItemsContainer" class="cart-items-list" hidden></div>

                    <!-- Ringkasan biaya sementara (Ongkos Kirim + Biaya Kecepatan Reguler/Kilat) -->
                    <div class="cart-temp-summary">
                        <div class="temp-row">
                            <span>Ongkos kirim</span>
                            <strong id="textOngkosKirim">Rp <?= number_format($ongkirDasar, 0, ',', '.'); ?></strong>
                        </div>
                        <div class="temp-row">
                            <span>Biaya kecepatan (Reguler +Rp 0 / Kilat +Rp 2.500)</span>
                            <strong id="textBiayaKecepatan">Rp 0</strong>
                        </div>
                        <div class="temp-row temp-total">
                            <span>Total sementara</span>
                            <strong id="textTotalSementara">Rp <?= number_format($ongkirDasar, 0, ',', '.'); ?></strong>
                        </div>
                    </div>
                </div>

                <!-- KOTAK B: PILIH JENIS LAYANAN (KOTAK PUTUS-PUTUS RAPI) -->
                <div class="sub-box picker-box">
                    <div class="picker-title">Pilih jenis layanan</div>

                    <!-- 1. Barang yang mau dilaundry (Kiloan utama maupun item satuan opsional) -->
                    <div class="form-group">
                        <label for="selectBarang">Barang yang mau dilaundry</label>
                        <select id="selectBarang">
                            <option value="">-- Pilih paket / barang --</option>
                            <?php foreach ($daftarBarangUnik as $item) : ?>
                                <option
                                    value="<?= esc($item['nama_layanan']); ?>"
                                    data-id="<?= esc((string) $item['id']); ?>"
                                    data-kategori="<?= esc($item['kategori']); ?>"
                                >
                                    [<?= esc($item['kategori']); ?>] <?= esc($item['nama_layanan']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-helper">
                            Pakaian umum tidak wajib memilih satuan; seprai/bedcover, karpet, sepatu, atau tas bersifat opsional.
                        </small>
                    </div>

                    <!-- 2. Kecepatan layanan (Reguler +Rp 0 atau Kilat +Rp 2.500) -->
                    <div class="form-group">
                        <label for="selectKecepatan">Kecepatan layanan</label>
                        <select id="selectKecepatan">
                            <option value="">-- Pilih kecepatan --</option>
                            <option value="Reguler" data-biaya="0" data-estimasi="3 Hari">Reguler (3 Hari • +Rp 0)</option>
                            <option value="Kilat" data-biaya="<?= $biayaKilatSatuan; ?>" data-estimasi="1 Hari">Kilat (1 Hari • +Rp 2.500)</option>
                        </select>
                    </div>

                    <!-- 3. Jumlah kantong (wadah plastik/tas cucian agar jumlahnya cocok saat diantar kembali) -->
                    <div class="form-group">
                        <label for="inputJumlahKantong">Jumlah kantong</label>
                        <input
                            type="number"
                            id="inputJumlahKantong"
                            min="1"
                            max="50"
                            step="1"
                            placeholder="Cth: 2"
                            inputmode="numeric"
                        >
                        <small class="field-helper">
                            Jumlah kantong/tas wadah cucian saat dijemput agar saat diantar kembali jumlah wadahnya cocok.
                        </small>
                    </div>

                    <!-- Pesan validasi singkat bila pengguna klik tambah sebelum mengisi pilihan di atas -->
                    <div id="pickerValidationMsg" class="picker-warning" hidden></div>

                    <!-- Tombol memasukkan layanan terpilih ke keranjang cucian -->
                    <button type="button" id="btnMasukkanKeranjang" class="btn-add-cart">
                        + Masukkan ke keranjang
                    </button>
                </div>

                <!-- Wadah input tersembunyi (layanan_id[], nama_layanan[], kecepatan[], jumlah_kantong[], dll) yang diisi oleh order.js -->
                <div id="hiddenOrderInputs"></div>

                <!-- Catatan informasi bahwa perkiraan berat/kg tidak diinput pelanggan di awal -->
                <p class="info-note">* Berat/jumlah akhir akan ditimbang dan dihitung secara akurat oleh kurir/admin saat penjemputan.</p>
            </section>

            <!-- =============================================================== -->
            <!-- BAGIAN 2: LOKASI, PATOKAN, FOTO & JADWAL PENJEMPUTAN (DIPERBARUI) -->
            <!-- =============================================================== -->
            <section class="form-card">
                <div class="card-head">
                    <h3>2. Alamat & Jadwal Jemput</h3>
                </div>

                <!-- KOTAK PENCARIAN TITIK LOKASI / JALAN / GEDUNG (OTOMATIS + GPS + GOOGLE MAPS) -->
                <div class="sub-box location-picker-box">
                    <div class="location-header-row">
                        <label for="cariLokasiMaps" class="location-box-title">Cari Jalan / Gedung / Titik Maps</label>
                        <!-- Tombol mengambil lokasi GPS perangkat secara otomatis -->
                        <button type="button" id="btnGunakanLokasiGps" class="btn-gps-mini" title="Ambil koordinat GPS saat ini">
                            📍 Lokasi Saya
                        </button>
                    </div>

                    <!-- Kolom ketik nama jalan, gedung, kampus, atau perumahan -->
                    <div class="autocomplete-wrap">
                        <input
                            type="text"
                            id="cariLokasiMaps"
                            name="titik_lokasi"
                            placeholder="Ketik nama jalan, gedung, atau tempat (cth: Jl. Pahlawan Semarang)"
                            autocomplete="off"
                            value="<?= esc(old('titik_lokasi')); ?>"
                        >
                        <!-- Daftar hasil saran lokasi yang bisa langsung diklik -->
                        <div id="hasilPencarianLokasi" class="autocomplete-results" hidden></div>
                    </div>

                    <small id="statusLokasiMaps" class="field-helper">
                        Ketik minimal 3 huruf lalu klik salah satu hasil saran, atau gunakan tombol <strong>Lokasi Saya</strong> agar terhubung ke Google Maps.
                    </small>

                    <!-- Kartu info titik terpilih & tautan langsung ke Google Maps -->
                    <div id="selectedMapsPreview" class="maps-link-card" hidden>
                        <div class="maps-link-text">
                            <span class="maps-pin-badge">Titik Maps Tersimpan</span>
                            <p id="teksTitikTerpilih" class="maps-coord-text"></p>
                        </div>
                        <a
                            id="linkBukaGoogleMaps"
                            href="#"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn-open-maps"
                        >
                            Buka Maps ↗
                        </a>
                    </div>

                    <!-- Input tersembunyi untuk menyimpan koordinat & tautan Google Maps ke database/controller -->
                    <input type="hidden" id="latitudeInput" name="latitude" value="<?= esc(old('latitude')); ?>">
                    <input type="hidden" id="longitudeInput" name="longitude" value="<?= esc(old('longitude')); ?>">
                    <input type="hidden" id="linkGoogleMapsInput" name="link_google_maps" value="<?= esc(old('link_google_maps')); ?>">
                </div>

                <!-- Kolom alamat lengkap rumah & patokan (nomor rumah, blok, warna pagar, dll) -->
                <div class="form-group">
                    <label for="alamat_pickup">Alamat Lengkap Rumah & Patokan</label>
                    <!-- old('alamat_pickup', $alamat_default) memakai input lama jika gagal submit, atau alamat default user -->
                    <textarea id="alamat_pickup" name="alamat_pickup" rows="2" placeholder="Tulis alamat rumah lengkap, no. rumah/blok, RT/RW, dan patokan (cth: pagar hitam depan warung)" required><?= esc(old('alamat_pickup', $alamat_default)); ?></textarea>
                </div>

                <!-- KOTAK UNGGAH FOTO PATOKAN RUMAH & FOTO TAS LAUNDRY (JIKA DITINGGAL DI DEPAN RUMAH) -->
                <div class="sub-box photo-upload-box">
                    <div class="photo-box-title">Foto Pendukung Penjemputan (Opsional)</div>

                    <!-- 1. Unggah Foto Patokan Rumah -->
                    <div class="form-group">
                        <label for="fotoPatokanRumah">Foto Patokan Rumah / Depan Rumah</label>
                        <input
                            type="file"
                            id="fotoPatokanRumah"
                            name="foto_patokan_rumah"
                            class="file-input-custom"
                            accept="image/*"
                        >
                        <small class="field-helper">
                            Membantu kurir mengenali bentuk rumah, pagar, atau gang masuk saat tiba di lokasi.
                        </small>
                        <!-- Wadah pratinjau foto patokan rumah -->
                        <div id="previewPatokanWrap" class="photo-preview-box" hidden>
                            <img id="previewPatokanImg" src="#" alt="Pratinjau foto patokan rumah">
                            <button type="button" id="btnHapusFotoPatokan" class="btn-remove-photo" title="Hapus foto patokan">✕ Hapus</button>
                        </div>
                    </div>

                    <!-- 2. Unggah Foto Tas / Kantong Laundry (jika ditaruh di depan rumah saat tidak ada orang) -->
                    <div class="form-group">
                        <label for="fotoTasLaundry">Foto Tas / Kantong Laundry (Jika Ditinggal di Depan Rumah)</label>
                        <input
                            type="file"
                            id="fotoTasLaundry"
                            name="foto_tas_laundry"
                            class="file-input-custom"
                            accept="image/*"
                        >
                        <small class="field-helper">
                            Jika rumah sedang kosong dan cucian ditaruh di teras/depan rumah, unggah foto tas/kantongnya agar kurir tidak salah ambil.
                        </small>
                        <!-- Wadah pratinjau foto tas laundry -->
                        <div id="previewTasWrap" class="photo-preview-box" hidden>
                            <img id="previewTasImg" src="#" alt="Pratinjau foto tas laundry">
                            <button type="button" id="btnHapusFotoTas" class="btn-remove-photo" title="Hapus foto tas laundry">✕ Hapus</button>
                        </div>
                    </div>
                </div>

                <!-- Grid 2 kolom untuk tanggal dan sesi jam penjemputan -->
                <div class="grid-2">
                    <div class="form-group">
                        <label for="tanggal_pickup">Tanggal Jemput</label>
                        <!-- min="<?= date('Y-m-d'); ?>" mencegah pelanggan memilih tanggal yang sudah lewat -->
                        <input type="date" id="tanggal_pickup" name="tanggal_pickup" min="<?= date('Y-m-d'); ?>" value="<?= esc(old('tanggal_pickup', date('Y-m-d'))); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="jam_pickup">Sesi Jam Jemput</label>
                        <select id="jam_pickup" name="jam_pickup" required>
                            <option value="08:00 - 11:00">Pagi (08:00 - 11:00)</option>
                            <option value="13:00 - 16:00">Siang (13:00 - 16:00)</option>
                            <option value="16:30 - 19:30">Sore (16:30 - 19:30)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="catatan_pelanggan">Catatan Khusus (Opsional)</label>
                    <input type="text" id="catatan_pelanggan" name="catatan_pelanggan" placeholder="Misal: Pisahkan baju putih, jangan pakai pewangi menyengat" value="<?= esc(old('catatan_pelanggan')); ?>">
                </div>
            </section>

            <!-- =============================================================== -->
            <!-- BAGIAN 3: METODE PEMBAYARAN (TETAP UTUH)                        -->
            <!-- =============================================================== -->
            <section class="form-card">
                <div class="card-head">
                    <h3>3. Metode Pembayaran</h3>
                </div>

                <div class="payment-options">
                    <!-- Opsi bayar tunai (default terpilih dengan atribut checked) -->
                    <label class="pay-option">
                        <input type="radio" name="metode_pembayaran" value="Tunai (COD)" checked>
                        <div class="pay-content">
                            <span class="pay-title">💵 Tunai saat Jemput / Antar</span>
                            <span class="pay-desc">Bayar uang pas ke kurir setelah ditimbang</span>
                        </div>
                    </label>

                    <!-- Opsi bayar menggunakan QRIS -->
                    <label class="pay-option">
                        <input type="radio" name="metode_pembayaran" value="QRIS">
                        <div class="pay-content">
                            <span class="pay-title">📱 QRIS Laundry Nasywa</span>
                            <span class="pay-desc">Scan QRIS & masukkan nominal sesuai tagihan akhir</span>
                        </div>
                    </label>
                </div>
            </section>

            <!-- =============================================================== -->
            <!-- RINGKASAN TOTAL SEMENTARA & TOMBOL SUBMIT (TETAP UTUH)          -->
            <!-- =============================================================== -->
            <section class="summary-bar">
                <div class="total-info">
                    <span class="total-label">Total Sementara (Ongkir + Kecepatan)</span>
                    <!-- Angka total sementara diperbarui otomatis oleh order.js -->
                    <span class="total-amount" id="grandTotal">Rp <?= number_format($ongkirDasar, 0, ',', '.'); ?></span>
                </div>
                <!-- Tombol kirim form ke user/simpan-order -->
                <button type="submit" class="btn-submit-order">Pesan Jemput Sekarang</button>
            </section>
        </form>

        <!-- Bilah Navigasi Bawah (Class 'active' dipasang pada menu Pesan agar menyala) -->
        <nav class="bottom-nav">
            <a href="<?= base_url('user/home'); ?>" class="nav-item">
                <span class="nav-icon">🏠</span>
                <span class="nav-label">Beranda</span>
            </a>
            <a href="<?= base_url('user/order'); ?>" class="nav-item active">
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

    <!-- Menyimpan seluruh data layanan dan tarif ongkir/kilat dari PHP agar dapat dicocokkan oleh order.js -->
    <script>
        window.ORDER_DATA = {
            ongkosKirim: <?= $ongkirDasar; ?>,
            biayaKilat: <?= $biayaKilatSatuan; ?>,
            daftarLayanan: <?= json_encode(array_values($daftar_layanan ?? []), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
        };
    </script>

    <!-- Memuat file JavaScript keranjang, pencarian lokasi/maps, preview foto, & kalkulator total sementara -->
    <script src="<?= base_url('js/order.js'); ?>"></script>
</body>
</html>