<?php

// Menentukan namespace agar kelas model ini sesuai struktur folder app/Models di CodeIgniter 4
namespace App\Models;

// Mengimpor kelas dasar Model bawaan CodeIgniter 4
use CodeIgniter\Model;

class DetailPesananModel extends Model
{
    // Nama tabel di database Supabase yang ditangani oleh model ini
    protected $table = 'detail_pesanan';

    // Nama kolom primary key (kunci utama) pada tabel detail_pesanan
    protected $primaryKey = 'id';

    // Mengaktifkan auto-increment agar ID baru dibuat otomatis oleh database
    protected $useAutoIncrement = true;

    // Bentuk data hasil query dikembalikan sebagai array asosiatif (contoh: $row['subtotal'])
    protected $returnType = 'array';

    // Daftar kolom yang diizinkan untuk diisi/diubah lewat insert() atau update() demi keamanan
    protected $allowedFields = [
        'pesanan_id',    // Relasi foreign key ke id pada tabel pesanan
        'layanan_id',    // Relasi foreign key ke id pada tabel layanan
        'qty_estimasi',  // Perkiraan berat/jumlah awal saat pelanggan membuat order
        'qty_aktual',    // Berat/jumlah asli setelah ditimbang ulang oleh petugas/kurir
        'harga_satuan',  // Harga per kg/pcs yang dikunci saat transaksi dibuat
        'subtotal',      // Hasil perkalian harga_satuan dengan qty_estimasi
    ];

    // Menonaktifkan timestamp otomatis (created_at / updated_at) karena tabel ini tidak menggunakannya
    protected $useTimestamps = false;
}