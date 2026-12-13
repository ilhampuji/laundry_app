<?php

namespace App\Filters;

// Memanggil interface & class bawaan CodeIgniter 4 untuk membuat Filter (penjaga rute)
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    /**
     * Dijalankan SEBELUM controller tujuan dieksekusi.
     * Parameter $arguments berisi daftar role yang diizinkan dari Routes.php
     * Contoh: 'filter' => 'auth:user' menghasilkan $arguments = ['user']
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        // 1. Cek apakah pengguna sudah login (isLoggedIn bernilai true di session)
        if (!session()->get('isLoggedIn')) {
            // Jika belum login, paksa kembali ke halaman utama ('/') dengan pesan peringatan
            return redirect()->to('/')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        }

        // 2. Cek apakah rute ini membatasi role tertentu (misalnya khusus 'user', 'kurir', atau 'admin')
        if (!empty($arguments)) {
            // Ambil role milik pengguna yang sedang login dari session
            $rolePengguna = session()->get('role');

            // Jika role pengguna tidak termasuk dalam daftar role yang diizinkan pada rute ini:
            if (!in_array($rolePengguna, $arguments, true)) {
                // Arahkan kembali ke halaman beranda yang sesuai dengan role aslinya
                if ($rolePengguna === 'super_admin' || $rolePengguna === 'admin') {
                    return redirect()->to('/admin/dashboard')
                        ->with('error', 'Anda tidak memiliki izin membuka halaman tersebut.');
                } elseif ($rolePengguna === 'kurir') {
                    return redirect()->to('/kurir/tugas')
                        ->with('error', 'Anda tidak memiliki izin membuka halaman tersebut.');
                } else {
                    return redirect()->to('/user/home')
                        ->with('error', 'Anda tidak memiliki izin membuka halaman tersebut.');
                }
            }
        }
    }

    /**
     * Dijalankan SETELAH controller selesai dieksekusi (tidak perlu diisi untuk cek login).
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Dibiarkan kosong
    }
}