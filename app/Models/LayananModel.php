<?php
namespace App\Models;
use CodeIgniter\Model;

class LayananModel extends Model
{
    // menghubungkan model ini dengan tabel 'Layanan' di supabase
    protected $table            = 'layanan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    // kolom yang diizinkan untuk di kelola (nanti juga di pakai super admin)
    protected $allowedFields = [
        'kategori',
        'nama_layanan',
        'kecepatan',
        'estimasi_hari',
        'harga',
        'satuan'
    ];
    protected $useTimestamps = false;
}