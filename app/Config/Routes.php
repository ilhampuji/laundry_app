<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ============================================================================
// RUTE AUTENTIKASI (GERBANG MASUK & DAFTAR - BISA DIAKSES PUBLIK)
// ============================================================================
$routes->get('/', 'Auth::index');
$routes->post('/auth/daftar', 'Auth::prosesDaftar');
$routes->post('/auth/login', 'Auth::prosesLogin');
$routes->get('/auth/logout', 'Auth::logout');

// ============================================================================
// RUTE MODUL PELANGGAN (USER) - DIKUNCI DENGAN FILTER 'auth:user'
// ============================================================================
$routes->group('user', ['filter' => 'auth:user'], static function ($routes) {
    $routes->get('home', 'User::home');
    $routes->get('order', 'User::order');
    $routes->post('simpan-order', 'User::simpanOrder');
    $routes->get('detail/(:num)', 'User::detail/$1');
    $routes->post('upload-bukti/(:num)', 'User::uploadBukti/$1');
    $routes->get('riwayat', 'User::riwayat');
    $routes->get('profil', 'User::profil');
    $routes->post('profil/update', 'User::updateProfil');
    $routes->post('profil/password', 'User::updatePassword');
});

// ============================================================================
// RUTE MODUL KURIR - DIKUNCI DENGAN FILTER 'auth:kurir'
// ============================================================================
$routes->group('kurir', ['filter' => 'auth:kurir'], static function ($routes) {
    $routes->get('tugas', 'Kurir::tugas');
    $routes->post('jemput/(:num)', 'Kurir::konfirmasiJemput/$1');
    $routes->post('antar/(:num)', 'Kurir::konfirmasiAntar/$1');
});

// ============================================================================
// RUTE MODUL ADMIN & SUPER ADMIN - DIKUNCI DENGAN FILTER 'auth:admin,super_admin'
// ============================================================================
$routes->group('admin', ['filter' => 'auth:admin,super_admin'], static function ($routes) {
    // Dashboard utama operasional Admin & Super Admin
    $routes->get('dashboard', 'Admin::dashboard');

    // Kontrol buka / penuh / tutup & jam operasional outlet
    $routes->post('outlet/update', 'Admin::updateOutlet');

    // Simpan berat aktual timbangan, hitung tagihan akhir, & kirim WA hybrid
    $routes->post('timbang/(:num)', 'Admin::simpanTimbangan/$1');

    // Ubah tahapan status pesanan (misalnya Sedang Dicuci -> Siap Diantar)
    $routes->post('status/(:num)', 'Admin::updateStatusPesanan/$1');

    // Fitur khusus Super Admin: tambah & hapus akun Admin atau Kurir
    $routes->post('akun/tambah', 'Admin::tambahAkun');
    $routes->post('akun/hapus/(:num)', 'Admin::hapusAkun/$1');
});