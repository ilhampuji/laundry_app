<?php
namespace App\Controllers;
use App\Models\LayananModel;
use App\Models\PesananModel;

class User extends BaseController
{
    // =========================================================================
    // MENAMPILKAN HALAMAN BERANDA PELANGGAN (/user/home)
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
}