<?php
namespace App\Controllers;

// mengimpor model model yang dibutuhkan oleh controler user
use App\Models\LayananModel;
use App\Models\PesananModel;
use App\Models\DetailPesananModel;
use App\Models\UserModel;

class User extends BaseController
{
    // =========================================================================
    // 1. MENAMPILKAN HALAMAN BERANDA PELANGGAN (/user/home)
    // =========================================================================
    public function home()
    {
        // 1. keamanan akses (session guard)
        // cek apakah pengguna sudah login jika belum paksa kembali ke halaman masuk
        if (!session()->get('isLoggedIn')){
            return redirect()->to('/')->with('error', 'Silakan masuk terlebih dahulu untuk mengakses beranda.');
        }

        // ambil id dan nama pengguna yang tersimpan di session saat login tadi
        $userId = session()->get('user_id');

        // 2.mengambil daftar layanan dari supabase
        $layananModel = new LayananModel();

        // ambil khusus layanan kategori 'kiloan' dan urutkan berdasarkan ID
        $layananKiloan = $layananModel->where('kategori', 'kiloan')
                                     ->orderBy('id', 'ASC')
                                     ->findAll();

        // ambil khusus layanan kategori 'satuan' dan urutkan berdasarkan ID
        $layananSatuan = $layananModel->where('kategori', 'satuan')
                                      ->orderBy('id', 'ASC')
                                      ->findAll();

        // 3. ambil pesanan aktif (jika ada)
        $pesananModel = new PesananModel();
        $pesananAktif = $pesananModel->getPesananAktif($userId);

        // 4. bungkus semua data atif untuk dikirimkan ke file tampilan (view)
        $data = [
            'nama_user'      => (string) session()->get('nama'),
            'layanan_kiloan' => $layananKiloan,
            'layanan_satuan' => $layananSatuan,
            'pesanan_aktif'  => $pesananAktif
        ];

        return view('user/home', $data);
    }

    // =========================================================
    // 2. MENAPILKAN HALAMAN FORM ORDER PELANGGAN (/user/order)
    // =========================================================
    public function order()
    {
        //keamanan akses (sesion guard): sama dengan halaman home()
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Silakan masuk terlebih dahulu untuk membuat pesanan.');
        }

        // Mengambil ID pengguna yang sedang login dari session
        $userId = session()->get('user_id');

        // Membuat objek model untuk mengambil data layanan & profil pelanggan
        $layananModel = new LayananModel();
        $userModel    = new UserModel();

        // Mencari data lengkap pelanggan berdasarkan ID di tabel users
        $user = $userModel->find($userId);

        // Mengambil seluruh layanan dari Supabase, diurutkan per kategori lalu per ID
        $daftarLayanan = $layananModel->orderBy('kategori', 'ASC')
                                      ->orderBy('id', 'ASC')
                                      ->findAll();
        // Menyusun data yang akan dikirim ke view app/Views/user/order.php
        $data = [
            'nama_user'      => (string) session()->get('nama'),
            'alamat_default' => $user['alamat'] ?? '', // Pakai alamat tersimpan jika ada; jika kosong isi ''
            'no_hp_default'  => $user['no_hp'] ?? '',  // Pakai no HP tersimpan jika ada; jika kosong isi ''
            'daftar_layanan' => $daftarLayanan,
        ];

        // Menampilkan halaman form order dengan membawa array $data
        return view('user/order', $data);
    }

    // ========================================================================
    // 3. MEMPROSES & MENYIMPAN PESANAN BARU KE SUPABASE (/user/simpan-order)
    // ========================================================================
    public function simpanOrdeer()
    {
        // Keamanan akses (session guard): cegah akses langsung tanpa login
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/')->with('error', 'Sesi Anda telah berakhir. Silakan masuk kembali.');
        }

        // Mengambil ID pelanggan dari session aktif
        $userId = session()->get('user_id');

        // Mengambil seluruh input dari form POST
        // trim() digunakan untuk menghapus spasi berlebih di awal/akhir teks
        $alamatPickup    = trim((string) $this->request->getPost('alamat_pickup'));
        $tanggalPickup   = (string) $this->request->getPost('tanggal_pickup');
        $jamPickup       = (string) $this->request->getPost('jam_pickup');
        $metodeBayar     = (string) $this->request->getPost('metode_pembayaran');
        $catatan         = trim((string) $this->request->getPost('catatan_pelanggan'));

        // Mengambil input berupa array (karena pelanggan bisa menambah lebih dari 1 baris layanan)
        $layananIds      = $this->request->getPost('layanan_id') ?? [];
        $qtyEstimasiList = $this->request->getPost('qty_estimasi') ?? [];

        // Validasi wajib isi: pastikan alamat, jadwal, dan pilihan layanan tidak kosong
        if (empty($alamatPickup) || empty($tanggalPickup) || empty($jamPickup) || empty($layananIds)) {
            // withInput() mengembalikan ketikan lama pengguna agar tidak perlu mengetik ulang
            return redirect()->back()->withInput()->with('error', 'Lengkapi alamat penjemputan, jadwal, dan minimal satu layanan.');
        }

        // Menyiapkan instance model untuk operasi baca harga & simpan transaksi
        $layananModel       = new LayananModel();
        $pesananModel       = new PesananModel();
        $detailPesananModel = new DetailPesananModel();

        // Variabel penampung total biaya estimasi & daftar rincian item yang valid
        $totalEstimasi = 0;
        $itemsToInsert = [];

        // Melakukan perulangan untuk memeriksa setiap baris layanan yang dipilih pelanggan
        foreach ($layananIds as $index => $layananId) {
            // Mengambil qty pada indeks yang sama dengan layanan_id (float agar mendukung 1.5 kg, 2.5 kg, dst.)
            $qty = (float) ($qtyEstimasiList[$index] ?? 0);

            // Lewati baris ini jika jumlah/berat bernilai 0 atau negatif
            if ($qty <= 0) {
                continue;
            }

            // Ambil harga asli langsung dari database Supabase (keamanan agar harga tidak bisa dimanipulasi lewat Inspect Element)
            $layanan = $layananModel->find($layananId);

            if ($layanan) {
                $hargaSatuan    = (int) $layanan['harga'];
                $subtotal       = (int) round($hargaSatuan * $qty); // Membulatkan hasil perkalian ke angka bulat
                $totalEstimasi += $subtotal; // Menambahkan subtotal item ini ke total keseluruhan

                // Menyimpan sementara rincian item yang valid ke array $itemsToInsert
                $itemsToInsert[] = [
                    'layanan_id'   => $layanan['id'],
                    'qty_estimasi' => $qty,
                    'qty_aktual'   => null, // Belum ditimbang ulang oleh petugas saat order baru dibuat
                    'harga_satuan' => $hargaSatuan,
                    'subtotal'     => $subtotal,
                ];
            }
        }

        // Validasi tambahan: jika setelah dicek tidak ada item yang valid, batalkan penyimpanan
        if (empty($itemsToInsert)) {
            return redirect()->back()->withInput()->with('error', 'Jumlah/berat perkiraan minimal 1 untuk layanan yang dipilih.');
        }

        // Membuat kode invoice unik secara otomatis, contoh: INV-20261121-A4F9
        // random_bytes(2) menghasilkan 2 byte acak -> bin2hex mengubahnya jadi 4 karakter heksadesimal
        $kodeInvoice = 'INV-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        // Menyusun data utama pesanan untuk disimpan ke tabel `pesanan` di Supabase
        $pesananData = [
            'kode_invoice'      => $kodeInvoice,
            'pelanggan_id'      => $userId,
            'alamat_pickup'     => $alamatPickup,
            'tanggal_pickup'    => $tanggalPickup,
            'jam_pickup'        => $jamPickup,
            'catatan_pelanggan' => $catatan,
            'total_estimasi'    => $totalEstimasi,
            'total_final'       => null, // Akan diisi setelah cucian ditimbang ulang secara aktual
            'metode_pembayaran' => $metodeBayar,
            'status_pembayaran' => 'Belum Bayar', // Status pembayaran awal saat order dibuat
            'status_pesanan'    => 'Menunggu Penjemputan', // Status awal alur cucian
        ];

        // Menyimpan data ke tabel `pesanan`; parameter kedua `true` memerintahkan CI4 mengembalikan ID baris baru
        $pesananId = $pesananModel->insert($pesananData, true);

        // Jika proses penyimpanan ke tabel `pesanan` gagal, kembalikan ke form dengan pesan error
        if (!$pesananId) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan pesanan ke database. Silakan coba lagi.');
        }

        // Menyimpan setiap baris layanan ke tabel `detail_pesanan` menggunakan $pesananId yang baru didapat
        foreach ($itemsToInsert as $item) {
            $item['pesanan_id'] = $pesananId;
            $detailPesananModel->insert($item);
        }

        // Jika seluruh proses berhasil, arahkan kembali ke Beranda dan tampilkan pesan sukses
        return redirect()->to('/user/home')->with('success', 'Pesanan ' . $kodeInvoice . ' berhasil dibuat! Kurir akan segera menjemput.');
    }
}
    
