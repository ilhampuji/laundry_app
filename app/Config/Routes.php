<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ============================================================================
// RUTE AUTENTIKASI (GERBANG MASUK & DAFTAR)
// ============================================================================

// Saat alamat utama (http://localhost:8080/) dibuka, jalankan fungsi index() di Controller Auth
$routes->get('/', 'Auth::index');

// Saat form Daftar dikirim (method POST), jalankan fungsi prosesDaftar() di Controller Auth
$routes->post('/auth/daftar', 'Auth::prosesDaftar');

// Saat form Masuk dikirim (method POST), jalankan fungsi prosesLogin() di Controller Auth
$routes->post('/auth/login', 'Auth::prosesLogin');

// Saat tombol Keluar diklik, jalankan fungsi logout() di Controller Auth
$routes->get('/auth/logout', 'Auth::logout');

// =================================
// RUTER MODUL PELANGGAN (USER)
//==================================
$routes->get('/user/home', 'User::home');

// =================================
// RUTER ORDER (USER)
//==================================
// Mengelompokkan rute di bawah awalan URL "user/" agar rapi dan mudah dikelola
$routes->group('user', static function ($routes) {
    // Rute GET untuk menampilkan halaman Beranda pelanggan (/user/home)
    $routes->get('home', 'User::home');

    // Rute GET untuk menampilkan halaman Form Order pelanggan (/user/order)
    $routes->get('order', 'User::order');

    // Rute POST untuk menerima & memproses data kiriman form order (/user/simpan-order)
    $routes->post('simpan-order', 'User::simpanOrder');
});