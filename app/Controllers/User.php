<?php

// Menentukan namespace agar controller ini sesuai struktur folder app/Controllers di CodeIgniter 4
namespace App\Controllers;

// Mengimpor model-model yang dibutuhkan oleh Controller User
use App\Models\LayananModel;
use App\Models\PesananModel;
use App\Models\DetailPesananModel;
use App\Models\UserModel;
use App\Models\PengaturanOutletModel;

class User extends BaseController
{
    // Nomor WhatsApp Admin/Kasir Laundry Nasywa (format internasional tanpa tanda +)
    private string $nomorWaAdmin = '6289523327159';

    // =========================================================================
    // 1. MENAMPILKAN HALAMAN BERANDA PELANGGAN (/user/home)
    // =========================================================================
    public function home()
    {
        // Pastikan pengguna sudah login sebelum membuka beranda
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Silakan masuk terlebih dahulu untuk mengakses beranda.');
        }

        // Ambil ID pelanggan yang tersimpan di session aktif
        $userId       = (int) session()->get('user_id');
        $layananModel = new LayananModel();

        // Ambil daftar layanan kategori 'kiloan' dari database Supabase
        $layananKiloan = $layananModel->where('kategori', 'kiloan')
                                      ->orderBy('id', 'ASC')
                                      ->findAll();

        // Ambil daftar layanan kategori 'satuan' dari database Supabase
        $layananSatuan = $layananModel->where('kategori', 'satuan')
                                      ->orderBy('id', 'ASC')
                                      ->findAll();

        // Ambil 1 pesanan aktif terbaru milik pelanggan (status selain 'Selesai')
        $pesananModel = new PesananModel();
        $pesananAktif = $pesananModel->getPesananAktif($userId);

        // Cek status operasional outlet saat ini (buka / penuh / tutup)
        $outletModel  = new PengaturanOutletModel();
        $statusOutlet = $outletModel->cekStatusOutlet();

        // Bungkus semua data untuk dikirim ke view app/Views/user/home.php
        $data = [
            'nama_user'      => (string) session()->get('nama'),
            'layanan_kiloan' => $layananKiloan,
            'layanan_satuan' => $layananSatuan,
            'pesanan_aktif'  => $pesananAktif,
            'status_outlet'  => $statusOutlet,
        ];

        return view('user/home', $data);
    }

    // =========================================================================
    // 2. MENAMPILKAN HALAMAN FORM ORDER PELANGGAN (/user/order)
    // =========================================================================
    public function order()
    {
        // Pastikan pengguna sudah login sebelum membuka halaman order
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Silakan masuk terlebih dahulu untuk membuat pesanan.');
        }

        // Cegah akses halaman form order jika outlet sedang Penuh atau Tutup
        $outletModel  = new PengaturanOutletModel();
        $statusOutlet = $outletModel->cekStatusOutlet();
        if (!$statusOutlet['boleh_order']) {
            return redirect()->to('/user/home')->with('error', $statusOutlet['pesan']);
        }

        $userId       = (int) session()->get('user_id');
        $layananModel = new LayananModel();
        $userModel    = new UserModel();

        // Ambil alamat & nomor WA tersimpan (tanpa mengambil kolom password)
        $user = $userModel->select('id, nama, no_whatsapp, alamat_default')
                          ->find($userId);

        // Ambil seluruh daftar layanan dari Supabase
        $daftarLayanan = $layananModel->orderBy('kategori', 'ASC')
                                      ->orderBy('id', 'ASC')
                                      ->findAll();

        $data = [
            'nama_user'      => (string) session()->get('nama'),
            'alamat_default' => $user['alamat_default'] ?? '',
            'no_hp_default'  => $user['no_whatsapp'] ?? '',
            'daftar_layanan' => $daftarLayanan,
            'ongkos_kirim'   => 2000,
        ];

        return view('user/order', $data);
    }

    // =========================================================================
    // 3. MEMPROSES & MENYIMPAN PESANAN BARU KE SUPABASE (/user/simpan-order)
    // =========================================================================
    public function simpanOrder()
    {
        // Pastikan pengguna masih memiliki sesi login yang sah
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
        }

        // Proteksi server: tolak kiriman form jika outlet baru saja ditutup atau penuh
        $outletModel  = new PengaturanOutletModel();
        $statusOutlet = $outletModel->cekStatusOutlet();
        if (!$statusOutlet['boleh_order']) {
            return redirect()->to('/user/home')->with('error', $statusOutlet['pesan']);
        }

        // Ambil ID pelanggan langsung dari session aktif
        $userId = (int) session()->get('user_id');

        // Ambil & bersihkan input teks dari form POST
        $alamatPickup      = trim((string) $this->request->getPost('alamat_pickup'));
        $titikLokasi       = trim((string) $this->request->getPost('titik_lokasi'));
        $latRaw            = trim((string) $this->request->getPost('latitude'));
        $lonRaw            = trim((string) $this->request->getPost('longitude'));
        $linkGoogleMapsRaw = trim((string) $this->request->getPost('link_google_maps'));
        $tanggalPickup     = trim((string) $this->request->getPost('tanggal_pickup'));
        $jamPickup         = trim((string) $this->request->getPost('jam_pickup'));
        $metodeBayar       = trim((string) $this->request->getPost('metode_pembayaran'));
        $catatanRaw        = trim((string) $this->request->getPost('catatan_pelanggan'));

        // Ambil array item keranjang yang dikirim oleh order.js
        $layananIds        = $this->request->getPost('layanan_id');
        $kecepatanList     = $this->request->getPost('kecepatan');
        $jumlahKantongList = $this->request->getPost('jumlah_kantong');

        // Validasi alamat lengkap minimal 5 karakter
        if ($alamatPickup === '' || mb_strlen($alamatPickup) < 5) {
            return redirect()->back()->withInput()
                ->with('error', 'Alamat lengkap rumah & patokan wajib diisi minimal 5 karakter.');
        }

        // Validasi format tanggal (YYYY-MM-DD) & tidak boleh tanggal yang sudah lewat
        $objTanggal   = \DateTime::createFromFormat('Y-m-d', $tanggalPickup);
        $tanggalValid = $objTanggal && $objTanggal->format('Y-m-d') === $tanggalPickup;
        if (!$tanggalValid || $tanggalPickup < date('Y-m-d')) {
            return redirect()->back()->withInput()
                ->with('error', 'Tanggal penjemputan tidak valid atau sudah terlewat.');
        }

        // Whitelist sesi jam penjemputan
        $jamDiizinkan = ['08:00 - 11:00', '13:00 - 16:00', '16:30 - 19:30'];
        if (!in_array($jamPickup, $jamDiizinkan, true)) {
            return redirect()->back()->withInput()
                ->with('error', 'Pilihan sesi jam penjemputan tidak valid.');
        }

        // Whitelist metode pembayaran
        $metodeDiizinkan = ['Tunai (COD)', 'QRIS'];
        if (!in_array($metodeBayar, $metodeDiizinkan, true)) {
            return redirect()->back()->withInput()
                ->with('error', 'Metode pembayaran tidak valid.');
        }

        // Pastikan keranjang berisi minimal 1 item
        if (!is_array($layananIds) || count($layananIds) === 0) {
            return redirect()->back()->withInput()
                ->with('error', 'Masukkan minimal 1 layanan ke keranjang cucian sebelum memesan.');
        }

        // Validasi koordinat GPS atau tautan Share resmi Google Maps
        $linkGoogleMaps = null;
        if ($latRaw !== '' && $lonRaw !== '' && is_numeric($latRaw) && is_numeric($lonRaw)) {
            $lat = (float) $latRaw;
            $lon = (float) $lonRaw;

            if ($lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180) {
                $linkGoogleMaps = 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lon);
            }
        } elseif (
            $linkGoogleMapsRaw !== '' &&
            preg_match('#^https://(maps\.app\.goo\.gl|goo\.gl/maps|www\.google\.com/maps|maps\.google\.com)/#i', $linkGoogleMapsRaw)
        ) {
            $linkGoogleMaps = $linkGoogleMapsRaw;
        }

        // Hitung ulang ongkir & biaya kecepatan di server agar aman dari manipulasi browser
        $ongkirServer         = 2000;
        $tarifKilatServer     = 2500;
        $totalBiayaKecepatan  = 0;
        $itemsToInsert        = [];
        $ringkasanItemCatatan = [];

        $layananModel = new LayananModel();

        foreach ($layananIds as $index => $rawLayananId) {
            $idStr = trim((string) $rawLayananId);
            if ($idStr === '' || !ctype_digit($idStr) || (int) $idStr <= 0) {
                continue;
            }

            $layananId     = (int) $idStr;
            $kecepatan     = trim((string) ($kecepatanList[$index] ?? 'Reguler'));
            $jumlahKantong = (int) ($jumlahKantongList[$index] ?? 0);

            if (!in_array($kecepatan, ['Reguler', 'Kilat'], true)) {
                $kecepatan = 'Reguler';
            }
            if ($jumlahKantong < 1 || $jumlahKantong > 50) {
                continue;
            }

            $layanan = $layananModel->find($layananId);
            if (!$layanan) {
                continue;
            }

            $biayaKecepatanItem   = ($kecepatan === 'Kilat') ? $tarifKilatServer : 0;
            $totalBiayaKecepatan += $biayaKecepatanItem;

            $itemsToInsert[] = [
                'layanan_id'     => $layananId,
                'jumlah_kantong' => $jumlahKantong,
                'berat_aktual'   => null,
                'subtotal'       => $biayaKecepatanItem,
            ];

            $ringkasanItemCatatan[] = $layanan['nama_layanan'] . ' (' . $kecepatan . ', ' . $jumlahKantong . ' kantong)';
        }

        if (empty($itemsToInsert)) {
            return redirect()->back()->withInput()
                ->with('error', 'Layanan pada keranjang tidak valid atau belum tersedia di database.');
        }

        $totalHargaSementara = $ongkirServer + $totalBiayaKecepatan;

        // Proses unggahan foto pendukung secara aman
        $filePatokan = $this->request->getFile('foto_patokan_rumah');
        $fileTas     = $this->request->getFile('foto_tas_laundry');

        $hasilUploadPatokan = $this->simpanFotoAman($filePatokan, 'patokan');
        if ($hasilUploadPatokan['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $hasilUploadPatokan['error']);
        }

        $hasilUploadTas = $this->simpanFotoAman($fileTas, 'tas');
        if ($hasilUploadTas['error'] !== null) {
            $this->hapusFileJikaAda($hasilUploadPatokan['path']);
            return redirect()->back()->withInput()->with('error', $hasilUploadTas['error']);
        }

        // Susun catatan lengkap untuk kurir dan admin
        $bagianCatatan = [];
        if ($catatanRaw !== '') {
            $bagianCatatan[] = $catatanRaw;
        }
        $bagianCatatan[] = 'Rincian: ' . implode('; ', $ringkasanItemCatatan);
        if ($hasilUploadTas['path'] !== null) {
            $bagianCatatan[] = 'Foto tas laundry: ' . $hasilUploadTas['path'];
        }
        $catatanGabungan = implode(' | ', $bagianCatatan);

        // Buat kode invoice unik secara kriptografis
        $kodeInvoice = 'INV-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

        $pesananData = [
            'user_id'        => $userId,
            'kode_invoice'   => $kodeInvoice,
            'catatan_khusus' => $catatanGabungan,
            'alamat_pickup'  => $alamatPickup,
            'titik_maps'     => $linkGoogleMaps,
            'patokan_rumah'  => ($titikLokasi !== '') ? $titikLokasi : null,
            'foto_patokan'   => $hasilUploadPatokan['path'],
            'foto_tas'       => $hasilUploadTas['path'],
            'tanggal_pickup' => $tanggalPickup,
            'jam_pickup'     => $jamPickup,
            'metode_bayar'   => $metodeBayar,
            'ongkir'         => $ongkirServer,
            'biaya_layanan'  => $totalBiayaKecepatan,
            'total_harga'    => $totalHargaSementara,
            'status_pesanan' => 'Menunggu Penjemputan',
        ];

        // Simpan ke tabel `pesanan` dan `detail_pesanan` dalam satu transaksi atomik
        $db                 = \Config\Database::connect();
        $pesananModel       = new PesananModel();
        $detailPesananModel = new DetailPesananModel();

        $db->transStart();
        $pesananId = $pesananModel->insert($pesananData, true);

        if ($pesananId) {
            foreach ($itemsToInsert as $item) {
                $item['pesanan_id'] = $pesananId;
                $detailPesananModel->insert($item);
            }
        }
        $db->transComplete();

        if ($db->transStatus() === false || !$pesananId) {
            $this->hapusFileJikaAda($hasilUploadPatokan['path']);
            $this->hapusFileJikaAda($hasilUploadTas['path']);

            return redirect()->back()->withInput()
                ->with('error', 'Gagal menyimpan pesanan ke database. Silakan coba lagi.');
        }

        // Arahkan pelanggan langsung ke halaman detail pesanan yang baru dibuat
        return redirect()->to('/user/detail/' . $pesananId)
            ->with('success', 'Pesanan ' . $kodeInvoice . ' berhasil dibuat! Kurir akan segera menjemput.');
    }

    // =========================================================================
    // 4. MENAMPILKAN DETAIL PESANAN & PEMBAYARAN QRIS (/user/detail/(:num))
    // =========================================================================
    public function detail(int $pesananId)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $userId       = (int) session()->get('user_id');
        $pesananModel = new PesananModel();

        // Kunci query dengan user_id sesi untuk mencegah akses pesanan milik akun lain (IDOR)
        $pesanan = $pesananModel->where('id', $pesananId)
                                ->where('user_id', $userId)
                                ->first();

        if (!$pesanan) {
            return redirect()->to('/user/riwayat')
                ->with('error', 'Data pesanan tidak ditemukan atau bukan milik akun Anda.');
        }

        // Ambil rincian item cucian beserta nama & satuan layanan dari tabel `layanan`
        $detailModel = new DetailPesananModel();
        $detailItems = $detailModel->select('detail_pesanan.*, layanan.nama_layanan, layanan.kategori, layanan.satuan, layanan.harga')
                                   ->join('layanan', 'layanan.id = detail_pesanan.layanan_id', 'left')
                                   ->where('detail_pesanan.pesanan_id', $pesananId)
                                   ->orderBy('detail_pesanan.id', 'ASC')
                                   ->findAll();

        // Cek apakah cucian sudah ditimbang oleh Admin
        $sudahDitimbang = ($pesanan['status_pesanan'] !== 'Menunggu Penjemputan');
        foreach ($detailItems as $item) {
            if ($item['berat_aktual'] !== null && (float) $item['berat_aktual'] > 0) {
                $sudahDitimbang = true;
                break;
            }
        }

        // Susun tautan WhatsApp gratis (wa.me) untuk konfirmasi ke Admin setelah transfer QRIS
        $totalTagihanTeks  = 'Rp ' . number_format((int) $pesanan['total_harga'], 0, ',', '.');
        $pesanWaKonfirmasi = "Halo Admin Laundry Nasywa, saya *" . session()->get('nama') . "* ingin konfirmasi pembayaran QRIS untuk:\n"
            . "• Invoice: *" . $pesanan['kode_invoice'] . "*\n"
            . "• Total Tagihan: *" . $totalTagihanTeks . "*\n"
            . "Bukti transfer sudah saya unggah di aplikasi. Terima kasih!";

        $linkWaAdmin = 'https://wa.me/' . $this->nomorWaAdmin . '?text=' . rawurlencode($pesanWaKonfirmasi);

        $data = [
            'nama_user'       => (string) session()->get('nama'),
            'pesanan'         => $pesanan,
            'detail_items'    => $detailItems,
            'sudah_ditimbang' => $sudahDitimbang,
            'link_wa_admin'   => $linkWaAdmin,
        ];

        return view('user/detail', $data);
    }

    // =========================================================================
    // 5. MEMPROSES UNGGAH BUKTI BAYAR QRIS (/user/upload-bukti/(:num))
    // =========================================================================
    public function uploadBukti(int $pesananId)
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
        }

        $userId       = (int) session()->get('user_id');
        $pesananModel = new PesananModel();

        // Pastikan pesanan benar-benar milik user yang sedang login
        $pesanan = $pesananModel->where('id', $pesananId)
                                ->where('user_id', $userId)
                                ->first();

        if (!$pesanan) {
            return redirect()->to('/user/riwayat')
                ->with('error', 'Pesanan tidak ditemukan atau akses ditolak.');
        }

        // Pastikan metode pembayaran pesanan ini adalah QRIS
        if (($pesanan['metode_bayar'] ?? '') !== 'QRIS') {
            return redirect()->to('/user/detail/' . $pesananId)
                ->with('error', 'Unggah bukti transfer hanya berlaku untuk metode pembayaran QRIS.');
        }

        // Cegah unggah bukti bayar sebelum Admin menimbang cucian agar nominal tidak salah
        if (($pesanan['status_pesanan'] ?? '') === 'Menunggu Penjemputan') {
            return redirect()->to('/user/detail/' . $pesananId)
                ->with('error', 'Cucian belum ditimbang. Tunggu notifikasi total akhir sebelum membayar QRIS.');
        }

        $fileBukti = $this->request->getFile('bukti_bayar');
        if (!$fileBukti || $fileBukti->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->to('/user/detail/' . $pesananId)
                ->with('error', 'Silakan pilih foto bukti transfer QRIS terlebih dahulu.');
        }

        // Validasi & simpan gambar secara aman
        $hasilUpload = $this->simpanFotoAman($fileBukti, 'qris');
        if ($hasilUpload['error'] !== null) {
            return redirect()->to('/user/detail/' . $pesananId)
                ->with('error', $hasilUpload['error']);
        }

        // Simpan path bukti bayar baru ke kolom `bukti_bayar` pada tabel `pesanan`
        $berhasilUpdate = $pesananModel->update($pesananId, [
            'bukti_bayar' => $hasilUpload['path'],
        ]);

        if (!$berhasilUpdate) {
            $this->hapusFileJikaAda($hasilUpload['path']);
            return redirect()->to('/user/detail/' . $pesananId)
                ->with('error', 'Gagal menyimpan bukti pembayaran ke database. Silakan coba lagi.');
        }

        // Hapus file bukti lama jika pelanggan mengunggah ulang foto pengganti
        if (!empty($pesanan['bukti_bayar'])) {
            $this->hapusFileJikaAda((string) $pesanan['bukti_bayar']);
        }

        return redirect()->to('/user/detail/' . $pesananId)
            ->with('success', 'Bukti pembayaran QRIS berhasil diunggah! Silakan klik tombol Konfirmasi ke WhatsApp Admin.');
    }

    // =========================================================================
    // 6. MENAMPILKAN HALAMAN RIWAYAT PESANAN (/user/riwayat)
    // =========================================================================
    public function riwayat()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $userId       = (int) session()->get('user_id');
        $pesananModel = new PesananModel();

        // Ambil seluruh riwayat pesanan milik user yang login, urutkan dari terbaru
        $daftarPesanan = $pesananModel->where('user_id', $userId)
                                      ->orderBy('id', 'DESC')
                                      ->findAll();

        $data = [
            'nama_user'      => (string) session()->get('nama'),
            'daftar_pesanan' => $daftarPesanan,
        ];

        return view('user/riwayat', $data);
    }

    // =========================================================================
    // 7. MENAMPILKAN HALAMAN PROFIL PELANGGAN (/user/profil)
    // =========================================================================
    public function profil()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $userId    = (int) session()->get('user_id');
        $userModel = new UserModel();

        // Ambil data profil tanpa kolom password demi keamanan
        $user = $userModel->select('id, nama, email, no_whatsapp, alamat_default')
                          ->find($userId);

        if (!$user) {
            return redirect()->to('/auth/logout');
        }

        $data = [
            'nama_user' => (string) session()->get('nama'),
            'user'      => $user,
        ];

        return view('user/profil', $data);
    }

    // =========================================================================
    // 8. MEMPERBARUI DATA PROFIL PELANGGAN (/user/profil/update)
    // =========================================================================
    public function updateProfil()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Sesi Anda telah berakhir.');
        }

        $userId        = (int) session()->get('user_id');
        $nama          = trim((string) $this->request->getPost('nama'));
        $noWaRaw       = trim((string) $this->request->getPost('no_whatsapp'));
        $alamatDefault = trim((string) $this->request->getPost('alamat_default'));

        if ($nama === '' || mb_strlen($nama) < 3) {
            return redirect()->to('/user/profil')->withInput()
                ->with('error', 'Nama lengkap wajib diisi minimal 3 karakter.');
        }

        // Normalisasi nomor WhatsApp (hanya angka, awalan 0 diubah menjadi 62)
        $noWaAngka = preg_replace('/[^0-9]/', '', $noWaRaw);
        if (str_starts_with($noWaAngka, '0')) {
            $noWaAngka = '62' . substr($noWaAngka, 1);
        }

        if (strlen($noWaAngka) < 10 || strlen($noWaAngka) > 15) {
            return redirect()->to('/user/profil')->withInput()
                ->with('error', 'Format nomor WhatsApp tidak valid (10–15 digit angka).');
        }

        $userModel = new UserModel();

        // Pastikan nomor WhatsApp tidak dipakai akun lain
        $duplikatWa = $userModel->where('no_whatsapp', $noWaAngka)
                                ->where('id !=', $userId)
                                ->first();
        if ($duplikatWa) {
            return redirect()->to('/user/profil')->withInput()
                ->with('error', 'Nomor WhatsApp tersebut sudah terdaftar pada akun lain.');
        }

        $berhasil = $userModel->update($userId, [
            'nama'           => $nama,
            'no_whatsapp'    => $noWaAngka,
            'alamat_default' => $alamatDefault,
        ]);

        if (!$berhasil) {
            return redirect()->to('/user/profil')
                ->with('error', 'Gagal memperbarui profil. Silakan coba lagi.');
        }

        // Perbarui nama pada sesi aktif agar sapaan di header langsung berubah
        session()->set('nama', $nama);

        return redirect()->to('/user/profil')
            ->with('success', 'Data profil dan alamat default berhasil disimpan.');
    }

    // =========================================================================
    // 9. MEMPERBARUI KATA SANDI PELANGGAN (/user/profil/password)
    // =========================================================================
    public function updatePassword()
    {
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Sesi Anda telah berakhir.');
        }

        $userId             = (int) session()->get('user_id');
        $passwordLama       = (string) $this->request->getPost('password_lama');
        $passwordBaru       = (string) $this->request->getPost('password_baru');
        $konfirmasiPassword = (string) $this->request->getPost('konfirmasi_password');

        if ($passwordLama === '' || $passwordBaru === '' || $konfirmasiPassword === '') {
            return redirect()->to('/user/profil')
                ->with('error', 'Semua kolom kata sandi wajib diisi.');
        }

        if (strlen($passwordBaru) < 6) {
            return redirect()->to('/user/profil')
                ->with('error', 'Kata sandi baru minimal harus 6 karakter.');
        }

        if (!hash_equals($passwordBaru, $konfirmasiPassword)) {
            return redirect()->to('/user/profil')
                ->with('error', 'Konfirmasi kata sandi baru tidak cocok.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find($userId);

        if (!$user || !password_verify($passwordLama, (string) $user['password'])) {
            return redirect()->to('/user/profil')
                ->with('error', 'Kata sandi lama yang Anda masukkan salah.');
        }

        $berhasil = $userModel->update($userId, [
            'password' => password_hash($passwordBaru, PASSWORD_DEFAULT),
        ]);

        if (!$berhasil) {
            return redirect()->to('/user/profil')
                ->with('error', 'Gagal mengganti kata sandi. Silakan coba lagi.');
        }

        // Regenerasi ID sesi setelah perubahan kredensial
        session()->regenerate(true);

        return redirect()->to('/user/profil')
            ->with('success', 'Kata sandi akun berhasil diperbarui.');
    }

    // =========================================================================
    // 10. FUNGSI BANTUAN VALIDASI & SIMPAN FOTO UNGGAHAN SECARA AMAN
    // =========================================================================
    private function simpanFotoAman($file, string $awalan): array
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'error' => null];
        }

        if (!$file->isValid() || $file->hasMoved()) {
            return ['path' => null, 'error' => 'Gagal mengunggah foto ' . $awalan . '. Pastikan ukuran file tidak terlalu besar.'];
        }

        // Batasi ukuran maksimal 3 MB
        if ($file->getSize() > 3145728) {
            return ['path' => null, 'error' => 'Ukuran foto ' . $awalan . ' maksimal 3 MB.'];
        }

        $mimeAsli      = $file->getMimeType();
        $mimeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mimeAsli, $mimeDiizinkan, true)) {
            return ['path' => null, 'error' => 'Format foto ' . $awalan . ' harus berupa JPG, PNG, atau WEBP.'];
        }

        if (@getimagesize($file->getTempName()) === false) {
            return ['path' => null, 'error' => 'File foto ' . $awalan . ' rusak atau bukan gambar yang valid.'];
        }

        $folderTujuan = FCPATH . 'uploads/pesanan';
        if (!is_dir($folderTujuan)) {
            mkdir($folderTujuan, 0755, true);
        }

        $namaFileBaru = $awalan . '_' . $file->getRandomName();
        $file->move($folderTujuan, $namaFileBaru);

        return [
            'path'  => 'uploads/pesanan/' . $namaFileBaru,
            'error' => null,
        ];
    }

    private function hapusFileJikaAda(?string $relativePath): void
    {
        if ($relativePath !== null && $relativePath !== '') {
            $fullPath = FCPATH . $relativePath;
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }
}