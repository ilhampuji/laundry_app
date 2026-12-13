<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ============================================================================
// RUTE AUTENTIKASI (GERBANG MASUK & DAFTAR - BISA DIAKSES PUBLIK)
// ============================================================================

// Saat alamat utama (http://localhost:8080/) dibuka, jalankan fungsi index() di Controller Auth
$routes->get('/', 'Auth::index');

// Saat form Daftar dikirim (method POST), jalankan fungsi prosesDaftar() di Controller Auth
$routes->post('/auth/daftar', 'Auth::prosesDaftar');

// Saat form Masuk dikirim (method POST), jalankan fungsi prosesLogin() di Controller Auth
$routes->post('/auth/login', 'Auth::prosesLogin');

// Saat tombol Keluar diklik, jalankan fungsi logout() di Controller Auth
$routes->get('/auth/logout', 'Auth::logout');

// ============================================================================
// RUTE MODUL PELANGGAN (USER) - DIKUNCI DENGAN FILTER 'auth:user'
// ============================================================================
// Hanya pengguna yang sudah login DAN memiliki role 'user' yang boleh masuk ke grup ini
$routes->group('user', ['filter' => 'auth:user'], static function ($routes) {
    // Rute GET untuk menampilkan halaman Beranda pelanggan (/user/home)
    $routes->get('home', 'User::home');

    // Rute GET untuk menampilkan halaman Form Order pelanggan (/user/order)
    $routes->get('order', 'User::order');

    // Rute POST untuk menerima & memproses data kiriman form order (/user/simpan-order)
    $routes->post('simpan-order', 'User::simpanOrder');

    // Rute GET untuk menampilkan halaman Detail Pesanan & Pembayaran QRIS (/user/detail/1)
    $routes->get('detail/(:num)', 'User::detail/$1');

    // Rute POST untuk memproses unggahan foto bukti bayar QRIS (/user/upload-bukti/1)
    $routes->post('upload-bukti/(:num)', 'User::uploadBukti/$1');

    // Rute GET untuk menampilkan halaman Riwayat seluruh pesanan pelanggan (/user/riwayat)
    $routes->get('riwayat', 'User::riwayat');

    // Rute GET untuk menampilkan halaman Profil pelanggan (/user/profil)
    $routes->get('profil', 'User::profil');

    // Rute POST untuk menyimpan perubahan nama, no WhatsApp, & alamat default (/user/profil/update)
    $routes->post('profil/update', 'User::updateProfil');

    // Rute POST untuk memproses penggantian kata sandi akun (/user/profil/password)
    $routes->post('profil/password', 'User::updatePassword');
});