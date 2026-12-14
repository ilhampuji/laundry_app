<?php

namespace App\Controllers;

// Memanggil UserModel agar controller ini bisa membaca & menyimpan data ke tabel 'users'
use App\Models\UserModel;

class Auth extends BaseController
{
    // =========================================
    // 1. MENAMPILKAN HALAMAN MASUK & DAFTAR
    // =========================================
    public function index()
    {
        // Cek apakah pengguna sudah login sebelumnya menggunakan session
        if (session()->get('isLoggedIn')) {
            // Jika sudah login, arahkan langsung sesuai perannya (role)
            return $this->arahkanSesuaiRole(session()->get('role'));
        }
        
        // Jika belum login, tampilkan halaman app/Views/auth/login.php
        return view('auth/login');
    }

    // =================================================
    // 2. MEMPROSES PENDAFTARAN AKUN BARU (TAB DAFTAR)
    // =================================================
    public function prosesDaftar()
    {
        // Menyiapkan aturan validasi input dari form Daftar
        $aturanValidasi = [
            'nama' => [
                'rules'  => ['required', 'min_length[3]', 'max_length[100]'],
                'errors' => [
                    'required'   => 'Nama lengkap wajib diisi.',
                    'min_length' => 'Nama minimal terdiri dari 3 huruf.',
                    'max_length' => 'Nama maksimal 100 karakter.'
                ]
            ],
            'no_whatsapp' => [
                // is_unique[users.no_whatsapp] mengecek ke Supabase apakah nomor sudah terdaftar
                'rules'  => ['required', 'numeric', 'min_length[10]', 'max_length[15]', 'is_unique[users.no_whatsapp]'],
                'errors' => [
                    'required'   => 'Nomor WhatsApp wajib diisi.',
                    'numeric'    => 'Nomor WhatsApp hanya boleh berisi angka.',
                    'min_length' => 'Nomor WhatsApp minimal 10 digit.',
                    'max_length' => 'Nomor WhatsApp maksimal 15 digit.',
                    'is_unique'  => 'Nomor WhatsApp ini sudah terdaftar, silakan langsung Masuk.'
                ]
            ],
            'email' => [
                // permit_empty artinya email boleh kosong; jika diisi wajib valid & belum dipakai akun lain
                'rules'  => ['permit_empty', 'valid_email', 'is_unique[users.email]'],
                'errors' => [
                    'valid_email' => 'Format alamat email tidak valid.',
                    'is_unique'   => 'Email ini sudah digunakan akun lain.'
                ]
            ],
            'password' => [
                'rules'  => ['required', 'min_length[6]'],
                'errors' => [
                    'required'   => 'Password wajib diisi.',
                    'min_length' => 'Password minimal 6 karakter demi keamanan akun.'
                ]
            ]
        ];

        // Jalankan pengecekan validasi. Jika ada yang tidak sesuai aturan:
        if (!$this->validate($aturanValidasi)) {
            // Kembalikan ke halaman login, bawa pesan errornya, dan buka otomatis tab 'daftar'
            return redirect()->to('/')->withInput()
                ->with('error', $this->validator->listErrors())
                ->with('active_tab', 'daftar');
        }

        // Mengambil dan merapikan data yang diketik pengguna dari form HTML (method POST)
        $nama       = trim((string) $this->request->getPost('nama'));
        $noWhatsapp = trim((string) $this->request->getPost('no_whatsapp'));
        $emailInput = strtolower(trim((string) $this->request->getPost('email')));
        $password   = (string) $this->request->getPost('password');

        // PENTING UNTUK POSTGRESQL:
        // Jika email dikosongkan, ubah string kosong '' menjadi NULL asli agar tidak bentrok dengan aturan UNIQUE
        $email = ($emailInput !== '') ? $emailInput : null;

        // Enkripsi (acak) password menggunakan algoritma standar keamanan PHP (BCRYPT)
        $passwordTerenkripsi = password_hash($password, PASSWORD_DEFAULT);

        // Memanggil UserModel dan menyimpan data baru ke tabel 'users' di Supabase
        $userModel = new UserModel();
        $userModel->insert([
            'nama'        => $nama,
            'no_whatsapp' => $noWhatsapp,
            'email'       => $email,
            'password'    => $passwordTerenkripsi,
            'role'        => 'user' // Pendaftar dari halaman ini otomatis dikunci sebagai pelanggan ('user')
        ]);

        // Arahkan kembali ke halaman Masuk dengan pesan sukses berwarna hijau
        return redirect()->to('/')->with('success', 'Pendaftaran berhasil! Silakan masuk menggunakan akun baru Anda.');
    }

    // =========================================================================
    // 3. MEMPROSES LOGIN PENGGUNA (TAB MASUK)
    // =========================================================================
    public function prosesLogin()
    {
        // Mengambil input identitas (bisa berupa email atau no whatsapp) dan password
        $loginId  = trim((string) $this->request->getPost('login_id'));
        $password = (string) $this->request->getPost('password');

        // Validasi sederhana agar tidak kosong
        if ($loginId === '' || $password === '') {
            return redirect()->to('/')->with('error', 'Email/No. WhatsApp dan Password wajib diisi.');
        }

        // Mencari data pengguna di tabel 'users' Supabase berdasarkan email atau no WhatsApp
        $userModel = new UserModel();
        $user      = $userModel->where('email', strtolower($loginId))
                               ->orWhere('no_whatsapp', $loginId)
                               ->first();

        // PERBAIKAN KEAMANAN:
        // Pastikan akun ditemukan DAN password cocok dengan hash di database
        // Pesan error disamakan agar orang luar tidak bisa menebak akun mana yang terdaftar
        if (!$user || !password_verify($password, $user['password'])) {
            return redirect()->to('/')->withInput()
                ->with('error', 'Email/No. WhatsApp atau password salah.');
        }

        // PERBAIKAN KEAMANAN:
        // Ganti ID sesi lama dengan ID sesi baru setelah login berhasil (mencegah session fixation)
        session()->regenerate(true);

        // Simpan identitas pengguna dalam session server
        session()->set([
            'user_id'     => $user['id'],
            'nama'        => $user['nama'],
            'no_whatsapp' => $user['no_whatsapp'],
            'email'       => $user['email'],
            'role'        => $user['role'],
            'isLoggedIn'  => true
        ]);

        // Arahkan pengguna ke halaman dashboard sesuai perannya masing-masing
        return $this->arahkanSesuaiRole($user['role']);
    }

    // =========================================================================
    // 4. FUNGSI BANTUAN PENGARAHAN ROLE & LOGOUT
    // =========================================================================
    private function arahkanSesuaiRole($role)
    {
        if ($role === 'super_admin' || $role === 'admin') {
            return redirect()->to('/admin/dashboard');
        } elseif ($role === 'kurir') {
            return redirect()->to('/kurir/tugas');
        } else {
            // Default untuk pelanggan
            return redirect()->to('/user/home');
        }
    }

    public function logout()
    {
        // Menghapus seluruh data sesi login dan kembali ke halaman awal
        session()->destroy();
        return redirect()->to('/')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

}

