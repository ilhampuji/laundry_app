<?php

// Menentukan namespace agar kelas model ini sesuai struktur folder app/Models di CodeIgniter 4
namespace App\Models;

// Mengimpor kelas dasar Model bawaan CodeIgniter 4
use CodeIgniter\Model;

class PesananModel extends Model
{
    // Nama tabel di database Supabase yang ditangani oleh model ini
    protected $table = 'pesanan';

    // Nama kolom primary key (kunci utama) pada tabel pesanan
    protected $primaryKey = 'id';

    // Mengaktifkan auto-increment agar ID pesanan baru dibuat otomatis oleh database
    protected $useAutoIncrement = true;

    // Bentuk data hasil query dikembalikan sebagai array asosiatif
    protected $returnType = 'array';

    // Daftar kolom yang diizinkan untuk diisi atau diubah melalui insert() / update()
    protected $allowedFields = [
        'user_id',        // ID pelanggan pemilik pesanan (relasi ke tabel users)
        'kode_invoice',   // Kode unik pesanan (contoh: INV-20261213-A4F9)
        'catatan_khusus', // Catatan tambahan & rincian paket/kecepatan dari pelanggan
        'alamat_pickup',  // Alamat lengkap penjemputan/pengantaran
        'titik_maps',     // Tautan URL Google Maps titik lokasi pelanggan
        'patokan_rumah',  // Keterangan patokan jalan/gedung
        'foto_patokan',   // Path foto patokan rumah yang diunggah pelanggan
        'foto_tas',       // Path foto tas laundry dari pelanggan
        'foto_jemput',    // Path foto bukti saat kurir mengambil cucian di rumah pelanggan
        'foto_timbangan', // Path foto bukti hasil timbangan dari Admin
        'foto_antar',     // Path foto bukti saat kurir menyerahkan cucian bersih ke pelanggan
        'tanggal_pickup', // Tanggal jadwal penjemputan
        'jam_pickup',     // Sesi jam penjemputan
        'metode_bayar',   // Pilihan pembayaran ('Tunai (COD)' atau 'QRIS')
        'ongkir',         // Biaya ongkos kirim
        'biaya_layanan',  // Tambahan biaya layanan (misalnya paket Kilat)
        'total_harga',    // Total tagihan sementara maupun akhir setelah ditimbang
        'bukti_bayar',    // Path foto bukti transfer QRIS dari pelanggan
        'status_pesanan', // Tahapan status pesanan saat ini
    ];

    // Menonaktifkan timestamp otomatis bawaan CI4 jika kolom updated_at tidak dikelola model
    protected $useTimestamps = false;

    // =========================================================================
    // MENGAMBIL 1 PESANAN AKTIF TERBARU MILIK PELANGGAN (UNTUK BERANDA USER)
    // =========================================================================
    public function getPesananAktif(int $userId): ?array
    {
        // Cari pesanan milik user tertentu yang statusnya belum 'Selesai'
        $pesanan = $this->where('user_id', $userId)
                        ->where('status_pesanan !=', 'Selesai')
                        ->orderBy('id', 'DESC')
                        ->first();

        // Kembalikan array pesanan jika ditemukan, atau null jika tidak ada
        return is_array($pesanan) ? $pesanan : null;
    }
}