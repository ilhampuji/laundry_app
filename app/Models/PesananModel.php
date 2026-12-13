<?php
namespace App\Models;
use CodeIgniter\Model;

class PesananModel extends Model
{
    // menghubungkan model ini dengan tabel 'pesan' di supabase
    protected $table            = 'pesanan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    // seluruh kolom transaksi yang boleh diisi atau diperbarui oleh sistem
    protected $allowedFields = [
        'user_id',
        'kurir_id',
        'kode_invoice',
        'barang_berharga',
        'ada_luntur',
        'tas_kembali',
        'catatan_khusus',
        'alamat_pickup',
        'titik_maps',
        'patokan_rumah',
        'foto_patokan',
        'tanggal_pickup',
        'jam_pickup',
        'metode_bayar',
        'ongkir',
        'biaya_layanan',
        'total_harga',
        'bukti_bayar',
        'status_pesanan'
    ];

    protected $useTimestamps = false;

    // fungsi khusus untuk mengambil 1 pesanan terbaru milik pelanggan yang belum selesai
    public function getPesananAktif($userId)
    {
        return $this->where('user_id', $userId)
                    ->where('status_pesanan !=', 'Selesai')
                    ->orderBy('id', 'DESC')
                    ->first();
    }
    }