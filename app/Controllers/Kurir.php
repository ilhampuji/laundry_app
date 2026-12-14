<?php

// Menentukan namespace agar controller ini sesuai struktur folder app/Controllers di CodeIgniter 4
namespace App\Controllers;

// Mengimpor model PesananModel untuk membaca dan memperbarui data transaksi laundry
use App\Models\PesananModel;

class Kurir extends BaseController
{
    // =========================================================================
    // 1. MENAMPILKAN DAFTAR TUGAS KURIR: TAB AMBIL & TAB ANTAR (/kurir/tugas)
    // =========================================================================
    public function tugas()
    {
        // 1. Keamanan akses berlapis (session & role guard) selain filter di Routes.php
        if (!session()->get('isLoggedIn') || session()->get('role') !== 'kurir') {
            return redirect()->to('/')->with('error', 'Akses ditolak. Halaman ini khusus untuk akun Kurir.');
        }

        // Membuat instance PesananModel untuk mengambil daftar tugas dari Supabase
        $pesananModel = new PesananModel();

        // 2. Mengambil daftar pesanan untuk TAB AMBIL (status: 'Menunggu Penjemputan')
        // Digabung (JOIN) dengan tabel `users` agar kurir tahu nama & nomor WhatsApp pelanggan
        $daftarAmbil = $pesananModel
            ->select('pesanan.*, users.nama AS nama_pelanggan, users.no_whatsapp AS wa_pelanggan')
            ->join('users', 'users.id = pesanan.user_id', 'left')
            ->where('pesanan.status_pesanan', 'Menunggu Penjemputan')
            ->orderBy('pesanan.tanggal_pickup', 'ASC')
            ->orderBy('pesanan.id', 'ASC')
            ->findAll();

        // 3. Mengambil daftar pesanan untuk TAB ANTAR (status: 'Siap Diantar')
        // Diurutkan dari ID terlama agar pesanan yang lebih dulu selesai segera diantar
        $daftarAntar = $pesananModel
            ->select('pesanan.*, users.nama AS nama_pelanggan, users.no_whatsapp AS wa_pelanggan')
            ->join('users', 'users.id = pesanan.user_id', 'left')
            ->where('pesanan.status_pesanan', 'Siap Diantar')
            ->orderBy('pesanan.id', 'ASC')
            ->findAll();

        // 4. Mengirimkan seluruh data tugas ke view app/Views/kurir/tugas.php
        $data = [
            'nama_kurir'   => (string) session()->get('nama'),
            'daftar_ambil' => $daftarAmbil,
            'daftar_antar' => $daftarAntar,
        ];

        return view('kurir/tugas', $data);
    }

    // =========================================================================
    // 2. MEMPROSES BUKTI PENJEMPUTAN CUCIAN (/kurir/jemput/(:num))
    // =========================================================================
    public function konfirmasiJemput(int $pesananId)
    {
        // 1. Keamanan akses berlapis (session & role guard)
        if (!session()->get('isLoggedIn') || session()->get('role') !== 'kurir') {
            return redirect()->to('/')->with('error', 'Sesi tidak valid atau akses ditolak.');
        }

        // Membuat instance model pesanan
        $pesananModel = new PesananModel();

        // 2. Mencari data pesanan berdasarkan ID dari parameter URL
        $pesanan = $pesananModel->find($pesananId);

        // Cegah manipulasi ID jika pesanan tidak ada atau statusnya bukan 'Menunggu Penjemputan'
        if (!$pesanan || ($pesanan['status_pesanan'] ?? '') !== 'Menunggu Penjemputan') {
            return redirect()->to('/kurir/tugas?tab=ambil')
                ->with('error', 'Pesanan tidak ditemukan atau status penjemputan sudah diperbarui.');
        }

        // 3. Wajib mengunggah foto bukti penjemputan barang dari rumah pelanggan
        $fileJemput = $this->request->getFile('foto_jemput');
        if (!$fileJemput || $fileJemput->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->to('/kurir/tugas?tab=ambil')
                ->with('error', 'Wajib mengambil atau mengunggah foto bukti penjemputan barang.');
        }

        // Validasi keaslian file gambar & simpan ke folder public/uploads/operasional
        $hasilUpload = $this->simpanFotoOperasional($fileJemput, 'jemput');
        if ($hasilUpload['error'] !== null) {
            return redirect()->to('/kurir/tugas?tab=ambil')
                ->with('error', $hasilUpload['error']);
        }

        // 4. Perbarui kolom `foto_jemput` dan ubah status menjadi 'Menunggu Ditimbang'
        // Status ini akan langsung muncul di antrean penimbangan Admin outlet
        $berhasil = $pesananModel->update($pesananId, [
            'foto_jemput'    => $hasilUpload['path'],
            'status_pesanan' => 'Menunggu Ditimbang',
        ]);

        // Jika update ke Supabase gagal, hapus file foto yang baru saja diunggah agar tidak menjadi sampah
        if (!$berhasil) {
            $this->hapusFileJikaAda($hasilUpload['path']);
            return redirect()->to('/kurir/tugas?tab=ambil')
                ->with('error', 'Gagal memperbarui status penjemputan ke database. Silakan coba lagi.');
        }

        return redirect()->to('/kurir/tugas?tab=ambil')
            ->with('success', 'Penjemputan ' . $pesanan['kode_invoice'] . ' dikonfirmasi! Cucian siap ditimbang Admin.');
    }

    // =========================================================================
    // 3. MEMPROSES BUKTI PENGANTARAN CUCIAN SELESAI (/kurir/antar/(:num))
    // =========================================================================
    public function konfirmasiAntar(int $pesananId)
    {
        // 1. Keamanan akses berlapis (session & role guard)
        if (!session()->get('isLoggedIn') || session()->get('role') !== 'kurir') {
            return redirect()->to('/')->with('error', 'Sesi tidak valid atau akses ditolak.');
        }

        // Membuat instance model pesanan
        $pesananModel = new PesananModel();

        // 2. Mencari data pesanan berdasarkan ID
        $pesanan = $pesananModel->find($pesananId);

        // Pastikan status pesanan memang sedang 'Siap Diantar'
        if (!$pesanan || ($pesanan['status_pesanan'] ?? '') !== 'Siap Diantar') {
            return redirect()->to('/kurir/tugas?tab=antar')
                ->with('error', 'Pesanan tidak ditemukan atau belum berstatus Siap Diantar.');
        }

        // 3. Wajib mengunggah foto bukti penyerahan cucian bersih ke pelanggan
        $fileAntar = $this->request->getFile('foto_antar');
        if (!$fileAntar || $fileAntar->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->to('/kurir/tugas?tab=antar')
                ->with('error', 'Wajib mengambil atau mengunggah foto bukti pengantaran barang.');
        }

        // Validasi keaslian file gambar & simpan ke folder public/uploads/operasional
        $hasilUpload = $this->simpanFotoOperasional($fileAntar, 'antar');
        if ($hasilUpload['error'] !== null) {
            return redirect()->to('/kurir/tugas?tab=antar')
                ->with('error', $hasilUpload['error']);
        }

        // 4. Perbarui kolom `foto_antar` dan ubah status menjadi 'Selesai'
        $berhasil = $pesananModel->update($pesananId, [
            'foto_antar'     => $hasilUpload['path'],
            'status_pesanan' => 'Selesai',
        ]);

        // Bersihkan file jika penyimpanan database gagal
        if (!$berhasil) {
            $this->hapusFileJikaAda($hasilUpload['path']);
            return redirect()->to('/kurir/tugas?tab=antar')
                ->with('error', 'Gagal menyelesaikan status pengantaran ke database. Silakan coba lagi.');
        }

        return redirect()->to('/kurir/tugas?tab=antar')
            ->with('success', 'Pengantaran ' . $pesanan['kode_invoice'] . ' selesai! Terima kasih.');
    }

    // =========================================================================
    // 4. FUNGSI BANTUAN VALIDASI & SIMPAN FOTO BUKTI KURIR SECARA AMAN
    // =========================================================================
    private function simpanFotoOperasional($file, string $awalan): array
    {
        // Pastikan tidak ada error upload dan file belum dipindahkan sebelumnya
        if (!$file->isValid() || $file->hasMoved()) {
            return ['path' => null, 'error' => 'Gagal mengunggah foto ' . $awalan . '. Pastikan ukuran file tidak terlalu besar.'];
        }

        // Batasi ukuran maksimal file sebesar 3 MB (3.145.728 byte)
        if ($file->getSize() > 3145728) {
            return ['path' => null, 'error' => 'Ukuran foto bukti maksimal 3 MB.'];
        }

        // Periksa tipe MIME asli isi file (bukan hanya melihat ekstensi nama file)
        $mimeAsli      = $file->getMimeType();
        $mimeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mimeAsli, $mimeDiizinkan, true)) {
            return ['path' => null, 'error' => 'Format foto bukti harus berupa JPG, PNG, atau WEBP.'];
        }

        // Verifikasi struktur biner gambar menggunakan getimagesize()
        if (@getimagesize($file->getTempName()) === false) {
            return ['path' => null, 'error' => 'File yang dipilih rusak atau bukan gambar yang valid.'];
        }

        // Siapkan folder penyimpanan di public/uploads/operasional
        $folderTujuan = FCPATH . 'uploads/operasional';
        if (!is_dir($folderTujuan)) {
            mkdir($folderTujuan, 0755, true);
        }

        // Buat nama file acak kriptografis agar tidak bisa ditebak atau menimpa file lain
        $namaFileBaru = $awalan . '_' . $file->getRandomName();
        $file->move($folderTujuan, $namaFileBaru);

        return [
            'path'  => 'uploads/operasional/' . $namaFileBaru,
            'error' => null,
        ];
    }

    // =========================================================================
    // 5. FUNGSI BANTUAN HAPUS FILE JIKA QUERY DATABASE GAGAL
    // =========================================================================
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