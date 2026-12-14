<?php

// Menentukan namespace agar controller sesuai struktur folder app/Controllers di CodeIgniter 4
namespace App\Controllers;

// Mengimpor model-model yang dibutuhkan oleh Admin dan Super Admin
use App\Models\PesananModel;
use App\Models\DetailPesananModel;
use App\Models\UserModel;
use App\Models\PengaturanOutletModel;

class Admin extends BaseController
{
    // =========================================================================
    // 1. MENAMPILKAN DASHBOARD ADMIN & SUPER ADMIN (/admin/dashboard)
    // =========================================================================
    public function dashboard()
    {
        // 1. Keamanan akses berlapis (session & role guard) selain filter di Routes.php
        $role = (string) session()->get('role');
        if (!session()->get('isLoggedIn') || !in_array($role, ['admin', 'super_admin'], true)) {
            return redirect()->to('/')->with('error', 'Akses ditolak. Halaman ini khusus Admin & Super Admin.');
        }

        $isSuperAdmin        = ($role === 'super_admin');
        $pesananModel        = new PesananModel();
        $detailPesananModel  = new DetailPesananModel();
        $userModel           = new UserModel();
        $outletModel         = new PengaturanOutletModel();

        // 2. Ambil status & jam operasional outlet saat ini
        $pengaturanOutlet = $outletModel->getPengaturan();

        // 3. Ambil seluruh pesanan aktif & selesai beserta identitas pelanggan (JOIN users)
        $semuaPesanan = $pesananModel
            ->select('pesanan.*, users.nama AS nama_pelanggan, users.no_whatsapp AS wa_pelanggan')
            ->join('users', 'users.id = pesanan.user_id', 'left')
            ->orderBy('pesanan.id', 'DESC')
            ->findAll();

        // Ambil seluruh rincian item cucian (JOIN layanan) lalu kelompokkan berdasarkan pesanan_id
        $semuaDetail = $detailPesananModel
            ->select('detail_pesanan.*, layanan.nama_layanan, layanan.kategori, layanan.satuan, layanan.harga')
            ->join('layanan', 'layanan.id = detail_pesanan.layanan_id', 'left')
            ->orderBy('detail_pesanan.id', 'ASC')
            ->findAll();

        $detailPerPesanan = [];
        foreach ($semuaDetail as $det) {
            $pId = (int) ($det['pesanan_id'] ?? 0);
            $detailPerPesanan[$pId][] = $det;
        }

        // Pisahkan daftar pesanan berdasarkan tahap operasional agar mudah dikelola Admin
        $antreanTimbang  = []; // Status: 'Menunggu Ditimbang' (dan 'Menunggu Penjemputan' untuk pantauan)
        $sedangDicuci    = []; // Status: 'Sedang Dicuci' (termasuk verifikasi pembayaran QRIS)
        $siapDanSelesai  = []; // Status: 'Siap Diantar' & 'Selesai'

        foreach ($semuaPesanan as $p) {
            $p['items'] = $detailPerPesanan[(int) $p['id']] ?? [];
            $status     = (string) ($p['status_pesanan'] ?? '');

            if ($status === 'Menunggu Ditimbang' || $status === 'Menunggu Penjemputan') {
                $antreanTimbang[] = $p;
            } elseif ($status === 'Sedang Dicuci') {
                $sedangDicuci[] = $p;
            } else {
                $siapDanSelesai[] = $p;
            }
        }

        // 4. Data khusus Super Admin: Monitoring Pesanan Web berdasarkan tanggal & Kelola Akun Staf
        $tanggalMulai    = trim((string) ($this->request->getGet('tgl_mulai') ?? date('Y-m-01')));
        $tanggalAkhir    = trim((string) ($this->request->getGet('tgl_akhir') ?? date('Y-m-d')));
        $monitoringWeb   = [];
        $ringkasanWeb    = [
            'total_pesanan'   => 0,
            'total_pelanggan' => 0,
            'total_omzet'     => 0,
        ];
        $daftarStaf      = [];

        if ($isSuperAdmin) {
            // Validasi format tanggal filter YYYY-MM-DD agar aman
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) {
                $tanggalMulai = date('Y-m-01');
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir)) {
                $tanggalAkhir = date('Y-m-d');
            }

            // Ambil khusus pesanan yang masuk lewat sistem web pada rentang tanggal terpilih
            $monitoringWeb = $pesananModel
                ->select('pesanan.*, users.nama AS nama_pelanggan, users.no_whatsapp AS wa_pelanggan')
                ->join('users', 'users.id = pesanan.user_id', 'left')
                ->where('pesanan.tanggal_pickup >=', $tanggalMulai)
                ->where('pesanan.tanggal_pickup <=', $tanggalAkhir)
                ->orderBy('pesanan.tanggal_pickup', 'DESC')
                ->orderBy('pesanan.id', 'DESC')
                ->findAll();

            // Hitung jumlah pesanan web, jumlah pelanggan web unik, dan total omzet web
            $pelangganUnik = [];
            $totalOmzet    = 0;

            foreach ($monitoringWeb as $row) {
                $uid = (int) ($row['user_id'] ?? 0);
                if ($uid > 0) {
                    $pelangganUnik[$uid] = true;
                }
                $totalOmzet += (int) ($row['total_harga'] ?? 0);
            }

            $ringkasanWeb = [
                'total_pesanan'   => count($monitoringWeb),
                'total_pelanggan' => count($pelangganUnik),
                'total_omzet'     => $totalOmzet,
            ];

            // Ambil daftar akun staf ('admin' dan 'kurir') tanpa kolom password
            $daftarStaf = $userModel
                ->select('id, nama, email, no_whatsapp, role')
                ->whereIn('role', ['admin', 'kurir'])
                ->orderBy('role', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();
        }

        // Kirim seluruh data ke view app/Views/admin/dashboard.php
        $data = [
            'nama_petugas'      => (string) session()->get('nama'),
            'role_petugas'      => $role,
            'is_super_admin'    => $isSuperAdmin,
            'pengaturan_outlet' => $pengaturanOutlet,
            'antrean_timbang'   => $antreanTimbang,
            'sedang_dicuci'     => $sedangDicuci,
            'siap_dan_selesai'  => $siapDanSelesai,
            'tgl_mulai'         => $tanggalMulai,
            'tgl_akhir'         => $tanggalAkhir,
            'monitoring_web'    => $monitoringWeb,
            'ringkasan_web'     => $ringkasanWeb,
            'daftar_staf'       => $daftarStaf,
        ];

        return view('admin/dashboard', $data);
    }

    // =========================================================================
    // 2. MEMPERBARUI STATUS BUKA / PENUH / TUTUP & JAM OUTLET (/admin/outlet/update)
    // =========================================================================
    public function updateOutlet()
    {
        $role = (string) session()->get('role');
        if (!session()->get('isLoggedIn') || !in_array($role, ['admin', 'super_admin'], true)) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $statusBaru = strtolower(trim((string) $this->request->getPost('status_operasional')));
        $jamBuka    = trim((string) $this->request->getPost('jam_buka'));
        $jamTutup   = trim((string) $this->request->getPost('jam_tutup'));

        // Whitelist status operasional yang diizinkan
        if (!in_array($statusBaru, ['buka', 'penuh', 'tutup'], true)) {
            return redirect()->to('/admin/dashboard?tab=outlet')
                ->with('error', 'Pilihan status operasional outlet tidak valid.');
        }

        // Validasi format jam HH:MM (contoh: 08:00 dan 20:00)
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jamBuka) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jamTutup)) {
            return redirect()->to('/admin/dashboard?tab=outlet')
                ->with('error', 'Format jam buka atau jam tutup tidak valid (gunakan format HH:MM).');
        }

        $outletModel = new PengaturanOutletModel();
        $dataUpdate  = [
            'status_operasional' => $statusBaru,
            'jam_buka'           => $jamBuka,
            'jam_tutup'          => $jamTutup,
            'updated_at'         => date('Y-m-d H:i:s'),
        ];

        // Pastikan baris ID = 1 tersedia; jika belum ada maka insert, jika sudah ada maka update
        if ($outletModel->find(1)) {
            $outletModel->update(1, $dataUpdate);
        } else {
            $dataUpdate['id'] = 1;
            $outletModel->insert($dataUpdate);
        }

        $labelStatus = strtoupper($statusBaru);
        return redirect()->to('/admin/dashboard?tab=outlet')
            ->with('success', "Status outlet diperbarui menjadi {$labelStatus} (Jam kerja: {$jamBuka} - {$jamTutup} WIB).");
    }

    // =========================================================================
    // 3. SIMPAN BERAT TIMBANGAN, HITUNG TOTAL HARGA & KIRIM WA HYBRID (/admin/timbang/(:num))
    // =========================================================================
    public function simpanTimbangan(int $pesananId)
    {
        $role = (string) session()->get('role');
        if (!session()->get('isLoggedIn') || !in_array($role, ['admin', 'super_admin'], true)) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $pesananModel       = new PesananModel();
        $detailPesananModel = new DetailPesananModel();

        // Ambil data pesanan beserta nomor WhatsApp pelanggan
        $pesanan = $pesananModel
            ->select('pesanan.*, users.nama AS nama_pelanggan, users.no_whatsapp AS wa_pelanggan')
            ->join('users', 'users.id = pesanan.user_id', 'left')
            ->where('pesanan.id', $pesananId)
            ->first();

        if (!$pesanan) {
            return redirect()->to('/admin/dashboard?tab=timbang')
                ->with('error', 'Data pesanan tidak ditemukan.');
        }

        // Ambil array input berat_aktual dari form (format: berat[detail_id] => nilai_kg)
        $inputBerat = $this->request->getPost('berat');
        if (!is_array($inputBerat) || empty($inputBerat)) {
            return redirect()->to('/admin/dashboard?tab=timbang')
                ->with('error', 'Data berat timbangan wajib diisi.');
        }

        // Ambil seluruh item asli pesanan dari database (harga diambil langsung dari tabel `layanan`)
        $detailAsli = $detailPesananModel
            ->select('detail_pesanan.*, layanan.nama_layanan, layanan.satuan, layanan.harga')
            ->join('layanan', 'layanan.id = detail_pesanan.layanan_id', 'left')
            ->where('detail_pesanan.pesanan_id', $pesananId)
            ->findAll();

        if (empty($detailAsli)) {
            return redirect()->to('/admin/dashboard?tab=timbang')
                ->with('error', 'Rincian layanan pada pesanan ini tidak ditemukan.');
        }

        $updateItems          = [];
        $totalSubtotalCucian  = 0;
        $rincianTeksWa        = [];

        foreach ($detailAsli as $row) {
            $detailId = (int) $row['id'];
            $beratRaw = str_replace(',', '.', trim((string) ($inputBerat[$detailId] ?? '')));

            // Validasi berat harus berupa angka lebih dari 0 dan maksimal 500 kg/pcs
            if ($beratRaw === '' || !is_numeric($beratRaw) || (float) $beratRaw <= 0 || (float) $beratRaw > 500) {
                return redirect()->to('/admin/dashboard?tab=timbang')
                    ->with('error', 'Berat/jumlah untuk "' . ($row['nama_layanan'] ?? 'layanan') . '" harus berupa angka lebih dari 0.');
            }

            $beratAktual = round((float) $beratRaw, 2);
            $hargaSatuan = (int) ($row['harga'] ?? 0);
            $subtotal    = (int) round($beratAktual * $hargaSatuan);

            $totalSubtotalCucian += $subtotal;

            $updateItems[] = [
                'id'           => $detailId,
                'berat_aktual' => $beratAktual,
                'subtotal'     => $subtotal,
            ];

            $satuanTeks      = (string) ($row['satuan'] ?? 'kg');
            $rincianTeksWa[] = "- {$row['nama_layanan']}: {$beratAktual} {$satuanTeks} (Rp " . number_format($subtotal, 0, ',', '.') . ")";
        }

        // Hitung total tagihan akhir: Subtotal Cucian + Ongkir + Biaya Kecepatan Kilat
        $ongkir          = (int) ($pesanan['ongkir'] ?? 0);
        $biayaLayanan    = (int) ($pesanan['biaya_layanan'] ?? 0);
        $totalHargaAkhir = $totalSubtotalCucian + $ongkir + $biayaLayanan;

        // Proses unggah foto bukti timbangan (opsional jika Admin mengambil foto timbangan)
        $fileTimbangan   = $this->request->getFile('foto_timbangan');
        $pathTimbangan   = $pesanan['foto_timbangan'] ?? null;

        if ($fileTimbangan && $fileTimbangan->getError() !== UPLOAD_ERR_NO_FILE) {
            $hasilUpload = $this->simpanFotoOperasional($fileTimbangan, 'timbangan');
            if ($hasilUpload['error'] !== null) {
                return redirect()->to('/admin/dashboard?tab=timbang')
                    ->with('error', $hasilUpload['error']);
            }
            $pathTimbangan = $hasilUpload['path'];
        }

        // Simpan seluruh pembaruan detail & total pesanan dalam satu transaksi database
        $db = \Config\Database::connect();
        $db->transStart();

        foreach ($updateItems as $upd) {
            $detailPesananModel->update($upd['id'], [
                'berat_aktual' => $upd['berat_aktual'],
                'subtotal'     => $upd['subtotal'],
            ]);
        }

        $pesananModel->update($pesananId, [
            'total_harga'    => $totalHargaAkhir,
            'foto_timbangan' => $pathTimbangan,
            'status_pesanan' => 'Sedang Dicuci',
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('/admin/dashboard?tab=timbang')
                ->with('error', 'Gagal menyimpan hasil timbangan ke database. Silakan coba lagi.');
        }

        // =====================================================================
        // NOTIFIKASI WHATSAPP HYBRID (OPSI 2: API GATEWAY -> FALLBACK OPSI 1: wa.me)
        // =====================================================================
        $nomorWaPelanggan = $this->normalisasiNomorWa((string) ($pesanan['wa_pelanggan'] ?? ''));
        $namaPelanggan    = (string) ($pesanan['nama_pelanggan'] ?? 'Pelanggan');
        $kodeInvoice      = (string) $pesanan['kode_invoice'];
        $metodeBayar      = (string) ($pesanan['metode_bayar'] ?? 'Tunai (COD)');
        $linkDetailOrder  = base_url('user/detail/' . $pesananId);
        $totalTeks        = 'Rp ' . number_format($totalHargaAkhir, 0, ',', '.');

        $pesanWa = "Halo Kak *{$namaPelanggan}*,\n"
            . "Cucian Anda (*{$kodeInvoice}*) sudah ditimbang di *Laundry Nasywa*.\n\n"
            . "*Rincian Timbangan:*\n"
            . implode("\n", $rincianTeksWa) . "\n"
            . "- Ongkir: Rp " . number_format($ongkir, 0, ',', '.') . "\n"
            . "- Biaya Kilat: Rp " . number_format($biayaLayanan, 0, ',', '.') . "\n"
            . "*Total Tagihan: {$totalTeks}* ({$metodeBayar})\n\n"
            . "Lihat rincian pesanan & pembayaran QRIS di sini:\n{$linkDetailOrder}";

        $linkWaManual = $nomorWaPelanggan !== ''
            ? 'https://wa.me/' . $nomorWaPelanggan . '?text=' . rawurlencode($pesanWa)
            : '';

        // Coba kirim otomatis lewat API Gateway (jika token diisi di .env)
        $hasilApiWa = $this->kirimWhatsAppGateway($nomorWaPelanggan, $pesanWa);

        if ($hasilApiWa['terkirim']) {
            return redirect()->to('/admin/dashboard?tab=proses')
                ->with('success', "Timbangan {$kodeInvoice} disimpan ({$totalTeks}) & tagihan WA terkirim otomatis!")
                ->with('wa_fallback_url', $linkWaManual)
                ->with('wa_fallback_mode', 'auto_ok');
        }

        // Jika token API kosong atau kuota API habis, siapkan tombol kirim manual wa.me
        return redirect()->to('/admin/dashboard?tab=proses')
            ->with('success', "Timbangan {$kodeInvoice} disimpan ({$totalTeks}). Klik tombol hijau di bawah untuk kirim tagihan ke WA pelanggan.")
            ->with('wa_fallback_url', $linkWaManual)
            ->with('wa_fallback_mode', 'manual_needed')
            ->with('wa_api_note', $hasilApiWa['pesan']);
    }

    // =========================================================================
    // 4. MEMPERBARUI STATUS PESANAN (SEDANG DICUCI -> SIAP DIANTAR / SELESAI) (/admin/status/(:num))
    // =========================================================================
    public function updateStatusPesanan(int $pesananId)
    {
        $role = (string) session()->get('role');
        if (!session()->get('isLoggedIn') || !in_array($role, ['admin', 'super_admin'], true)) {
            return redirect()->to('/')->with('error', 'Akses ditolak.');
        }

        $statusBaru = trim((string) $this->request->getPost('status_pesanan'));

        // Whitelist status yang boleh ditetapkan Admin
        $statusDiizinkan = ['Menunggu Ditimbang', 'Sedang Dicuci', 'Siap Diantar', 'Selesai'];
        if (!in_array($statusBaru, $statusDiizinkan, true)) {
            return redirect()->to('/admin/dashboard?tab=proses')
                ->with('error', 'Pilihan status pesanan tidak valid.');
        }

        $pesananModel = new PesananModel();
        $pesanan      = $pesananModel->find($pesananId);

        if (!$pesanan) {
            return redirect()->to('/admin/dashboard?tab=proses')
                ->with('error', 'Pesanan tidak ditemukan.');
        }

        $pesananModel->update($pesananId, [
            'status_pesanan' => $statusBaru,
        ]);

        return redirect()->to('/admin/dashboard?tab=proses')
            ->with('success', 'Status invoice ' . $pesanan['kode_invoice'] . ' diperbarui menjadi "' . $statusBaru . '".');
    }

    // =========================================================================
    // 5. KHUSUS SUPER ADMIN: TAMBAH AKUN ADMIN ATAU KURIR (/admin/akun/tambah)
    // =========================================================================
    public function tambahAkun()
    {
        // Kunci ketat khusus role 'super_admin'
        if (!session()->get('isLoggedIn') || session()->get('role') !== 'super_admin') {
            return redirect()->to('/admin/dashboard')
                ->with('error', 'Akses ditolak. Hanya Super Admin yang dapat menambah akun staf.');
        }

        $nama        = trim((string) $this->request->getPost('nama'));
        $email       = strtolower(trim((string) $this->request->getPost('email')));
        $noWaRaw     = trim((string) $this->request->getPost('no_whatsapp'));
        $password    = (string) $this->request->getPost('password');
        $roleBaru    = trim((string) $this->request->getPost('role'));

        if ($nama === '' || mb_strlen($nama) < 3) {
            return redirect()->to('/admin/dashboard?tab=akun')
                ->with('error', 'Nama staf wajib diisi minimal 3 karakter.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to('/admin/dashboard?tab=akun')
                ->with('error', 'Format alamat email tidak valid.');
        }

        $noWa = $this->normalisasiNomorWa($noWaRaw);
        if (strlen($noWa) < 10 || strlen($noWa) > 15) {
            return redirect()->to('/admin/dashboard?tab=akun')
                ->with('error', 'Nomor WhatsApp harus berisi 10–15 digit angka.');
        }

        if (strlen($password) < 6) {
            return redirect()->to('/admin/dashboard?tab=akun')
                ->with('error', 'Kata sandi akun baru minimal 6 karakter.');
        }

        // Hanya izinkan pembuatan role 'admin' atau 'kurir' dari formulir ini
        if (!in_array($roleBaru, ['admin', 'kurir'], true)) {
            return redirect()->to('/admin/dashboard?tab=akun')
                ->with('error', 'Pilihan peran akun harus Admin atau Kurir.');
        }

        $userModel = new UserModel();

        // Cek duplikasi email atau nomor WhatsApp
        $sudahAda = $userModel->groupStart()
                                ->where('email', $email)
                                ->orWhere('no_whatsapp', $noWa)
                              ->groupEnd()
                              ->first();

        if ($sudahAda) {
            return redirect()->to('/admin/dashboard?tab=akun')
                ->with('error', 'Email atau nomor WhatsApp sudah terdaftar di sistem.');
        }

        $userModel->insert([
            'nama'           => $nama,
            'email'          => $email,
            'no_whatsapp'    => $noWa,
            'password'       => password_hash($password, PASSWORD_DEFAULT),
            'role'           => $roleBaru,
            'alamat_default' => 'Outlet Laundry Nasywa',
        ]);

        return redirect()->to('/admin/dashboard?tab=akun')
            ->with('success', 'Akun ' . strtoupper($roleBaru) . ' untuk "' . $nama . '" berhasil dibuat!');
    }

    // =========================================================================
    // 6. KHUSUS SUPER ADMIN: HAPUS AKUN STAF (/admin/akun/hapus/(:num))
    // =========================================================================
    public function hapusAkun(int $targetUserId)
    {
        // Kunci ketat khusus role 'super_admin'
        if (!session()->get('isLoggedIn') || session()->get('role') !== 'super_admin') {
            return redirect()->to('/admin/dashboard')
                ->with('error', 'Akses ditolak. Hanya Super Admin yang dapat menghapus akun staf.');
        }

        // Cegah Super Admin menghapus akunnya sendiri
        if ($targetUserId === (int) session()->get('user_id')) {
            return redirect()->to('/admin/dashboard?tab=akun')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $userModel  = new UserModel();
        $targetUser = $userModel->find($targetUserId);

        // Hanya izinkan menghapus akun ber-role 'admin' atau 'kurir'
        if (!$targetUser || !in_array($targetUser['role'] ?? '', ['admin', 'kurir'], true)) {
            return redirect()->to('/admin/dashboard?tab=akun')
                ->with('error', 'Akun staf tidak ditemukan atau tidak dapat dihapus.');
        }

        $userModel->delete($targetUserId);

        return redirect()->to('/admin/dashboard?tab=akun')
            ->with('success', 'Akun staf "' . $targetUser['nama'] . '" berhasil dihapus.');
    }

    // =========================================================================
    // 7. FUNGSI BANTUAN PENGIRIMAN WHATSAPP OTOMATIS VIA API GATEWAY (FONNTE)
    // =========================================================================
    private function kirimWhatsAppGateway(string $targetNomor, string $pesan): array
    {
        // Ambil token & endpoint API dari file .env (jika belum diisi, otomatis beralih ke wa.me)
        $apiToken = trim((string) env('WA_API_TOKEN', ''));
        $apiUrl   = trim((string) env('WA_API_URL', 'https://api.fonnte.com/send'));

        if ($apiToken === '' || $targetNomor === '' || !function_exists('curl_init')) {
            return [
                'terkirim' => false,
                'pesan'    => 'Token API WA belum diatur di .env, menggunakan tombol kirim manual.',
            ];
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => [
                'target'  => $targetNomor,
                'message' => $pesan,
            ],
            CURLOPT_HTTPHEADER     => [
                'Authorization: ' . $apiToken,
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlErr !== '' || $httpCode < 200 || $httpCode >= 300) {
            return [
                'terkirim' => false,
                'pesan'    => 'Koneksi API WA gagal, beralih ke tombol manual.',
            ];
        }

        $json = json_decode($response, true);
        // Gateway seperti Fonnte mengembalikan field 'status' === true jika kuota cukup & terkirim
        if (is_array($json) && !empty($json['status'])) {
            return [
                'terkirim' => true,
                'pesan'    => 'Terkirim otomatis via API Gateway.',
            ];
        }

        return [
            'terkirim' => false,
            'pesan'    => (string) ($json['reason'] ?? 'Kuota token API habis atau perangkat WA terputus.'),
        ];
    }

    // =========================================================================
    // 8. FUNGSI BANTUAN VALIDASI FOTO & NORMALISASI NOMOR WHATSAPP
    // =========================================================================
    private function normalisasiNomorWa(string $nomorRaw): string
    {
        $angka = preg_replace('/[^0-9]/', '', $nomorRaw);
        if ($angka === '') {
            return '';
        }
        if (str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        }
        return $angka;
    }

    private function simpanFotoOperasional($file, string $awalan): array
    {
        if (!$file->isValid() || $file->hasMoved()) {
            return ['path' => null, 'error' => 'Gagal mengunggah foto ' . $awalan . '.'];
        }

        if ($file->getSize() > 3145728) {
            return ['path' => null, 'error' => 'Ukuran foto timbangan maksimal 3 MB.'];
        }

        $mimeAsli      = $file->getMimeType();
        $mimeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'];
        if (!in_array($mimeAsli, $mimeDiizinkan, true)) {
            return ['path' => null, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
        }

        if (@getimagesize($file->getTempName()) === false) {
            return ['path' => null, 'error' => 'File foto timbangan rusak atau tidak valid.'];
        }

        $folderTujuan = FCPATH . 'uploads/operasional';
        if (!is_dir($folderTujuan)) {
            mkdir($folderTujuan, 0755, true);
        }

        $namaFileBaru = $awalan . '_' . $file->getRandomName();
        $file->move($folderTujuan, $namaFileBaru);

        return [
            'path'  => 'uploads/operasional/' . $namaFileBaru,
            'error' => null,
        ];
    }
}