<?php

// Menentukan namespace agar kelas model sesuai struktur folder app/Models di CodeIgniter 4
namespace App\Models;

// Mengimpor kelas dasar Model bawaan CodeIgniter 4
use CodeIgniter\Model;

class PengaturanOutletModel extends Model
{
    // Nama tabel pengaturan di database Supabase
    protected $table = 'pengaturan_outlet';

    // Nama kolom primary key pada tabel pengaturan_outlet
    protected $primaryKey = 'id';

    // Primary key diisi tetap dengan ID = 1 (single-row configuration)
    protected $useAutoIncrement = false;

    // Bentuk data hasil query dikembalikan sebagai array asosiatif
    protected $returnType = 'array';

    // Daftar kolom yang diizinkan untuk diubah melalui model ini
    protected $allowedFields = [
        'status_operasional', // Nilai yang valid: 'buka', 'penuh', 'tutup'
        'jam_buka',           // Format jam buka outlet, contoh: '08:00'
        'jam_tutup',          // Format jam tutup outlet, contoh: '20:00'
        'updated_at',         // Waktu terakhir pengaturan diperbarui
    ];

    // Menonaktifkan timestamp otomatis bawaan CI4 karena updated_at diisi manual
    protected $useTimestamps = false;

    // =========================================================================
    // MENGAMBIL PENGATURAN OUTLET SAAT INI (DENGAN NILAI DEFAULT AMAN)
    // =========================================================================
    public function getPengaturan(): array
    {
        // Ambil baris konfigurasi utama dengan ID = 1
        $data = $this->find(1);

        // Jika baris belum ada di database, kembalikan nilai default 'buka'
        if (!is_array($data)) {
            return [
                'id'                 => 1,
                'status_operasional' => 'buka',
                'jam_buka'           => '08:00',
                'jam_tutup'          => '20:00',
            ];
        }

        return $data;
    }

    // =========================================================================
    // MENGECEK APAKAH PELANGGAN BOLEH MEMBUAT PESANAN SAAT INI
    // =========================================================================
    public function cekStatusOutlet(): array
    {
        // Ambil pengaturan terbaru dari tabel pengaturan_outlet
        $pengaturan = $this->getPengaturan();
        $status     = strtolower(trim((string) ($pengaturan['status_operasional'] ?? 'buka')));
        $jamBuka    = trim((string) ($pengaturan['jam_buka'] ?? '08:00'));
        $jamTutup   = trim((string) ($pengaturan['jam_tutup'] ?? '20:00'));

        // 1. Jika Admin/Super Admin menandai status outlet 'penuh'
        if ($status === 'penuh') {
            return [
                'boleh_order' => false,
                'kode'        => 'penuh',
                'jam_buka'    => $jamBuka,
                'jam_tutup'   => $jamTutup,
                'pesan'       => 'Mohon maaf, pesanan laundry saat ini sedang penuh. Silakan coba kembali beberapa saat lagi.',
            ];
        }

        // 2. Jika Admin/Super Admin menandai status outlet 'tutup' secara manual
        if ($status === 'tutup') {
            return [
                'boleh_order' => false,
                'kode'        => 'tutup',
                'jam_buka'    => $jamBuka,
                'jam_tutup'   => $jamTutup,
                'pesan'       => 'Laundry sedang tutup. Anda dapat membuat pesanan kembali pada jam buka (' . $jamBuka . ' - ' . $jamTutup . ' WIB).',
            ];
        }

        // 3. Jika status 'buka', periksa juga apakah waktu sekarang (WIB) berada di dalam jam kerja
        $zonaWib     = new \DateTimeZone('Asia/Jakarta');
        $sekarangWib = new \DateTime('now', $zonaWib);
        $jamSekarang = $sekarangWib->format('H:i');

        if ($jamBuka !== '' && $jamTutup !== '' && ($jamSekarang < $jamBuka || $jamSekarang >= $jamTutup)) {
            return [
                'boleh_order' => false,
                'kode'        => 'tutup',
                'jam_buka'    => $jamBuka,
                'jam_tutup'   => $jamTutup,
                'pesan'       => 'Laundry sedang tutup di luar jam operasional. Anda dapat order kembali pada jam buka (' . $jamBuka . ' - ' . $jamTutup . ' WIB).',
            ];
        }

        // Jika lolos semua pengecekan, outlet buka dan siap menerima order
        return [
            'boleh_order' => true,
            'kode'        => 'buka',
            'jam_buka'    => $jamBuka,
            'jam_tutup'   => $jamTutup,
            'pesan'       => 'Outlet buka (' . $jamBuka . ' - ' . $jamTutup . ' WIB).',
        ];
    }
}