<?php

namespace App\Controllers;

// memanggil usermodel agar controler ini bisa membaca & menyimpan data ke rabel 'user'
use App\Models\UserModel;

class Auth extends BaseController
{
    // =========================================
    // 1. MENAMPILKAN HALAMAN MASUK & DAFTAR 
    // =========================================
    public function index()
    {
        // cek apakah penguuna sudah login sebelumnya menggunakan session
        if (session()->get('isLoggedIn')){
            // jika sudah login, diarahkan langsung sesuai perannya (role)
            // login super admin di arahkan ke super admin
            // login admin ke admin
            // login user ke user
            // login kurir ke kurir
            return $this->arahkanSesuaiRole(session()->get('role'));
        }
        // jika belum login tampilannya app/Views/auth/login.php
        return view('auth/login');
    }

     // =================================================
     // 2. MEMPEROSES PENDAFTARAN AKUN BARU (TAB DAFTAR)
     // =================================================
    public function prosesDaftar()
    {
        // Menyiapkan aturan validasi input dari form Daftar (menggunakan format array agar bebas salah spasi)
        $aturanValidasi = [
            'nama' => [
                'rules'  => ['required', 'min_length[3]'],
                'errors' => [
                    'required'   => 'Nama lengkap wajib diisi.',
                    'min_length' => 'Nama minimal terdiri dari 3 huruf.'
                ]
            ],
            'no_whatsapp' => [
                // is_unique[users.no_whatsapp] mengecek ke Supabase apakah nomor sudah terdaftar
                'rules'  => ['required', 'numeric', 'min_length[10]', 'is_unique[users.no_whatsapp]'],
                'errors' => [
                    'required'   => 'Nomor WhatsApp wajib diisi.',
                    'numeric'    => 'Nomor WhatsApp hanya boleh berisi angka.',
                    'min_length' => 'Nomor WhatsApp minimal 10 digit.',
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

        // Mengambil data yang diketik pengguna dari form HTML (method POST)
        $nama       = $this->request->getPost('nama');
        $noWhatsapp = $this->request->getPost('no_whatsapp');
        $emailInput = $this->request->getPost('email');
        $password   = $this->request->getPost('password');

        // PENTING UNTUK POSTGRESQL:
        // Jika email dikosongkan, ubah string kosong '' menjadi NULL asli agar tidak bentrok dengan aturan UNIQUE
        $email = !empty($emailInput) ? $emailInput : null;

        // Enkripsi (acak) password menggunakan algoritma BCRYPT standar keamanan PHP
        $passwordTerenkripsi = password_hash($password, PASSWORD_DEFAULT);

        // Memanggil UserModel dan menyimpan data baru ke tabel 'users' di Supabase
        $userModel = new UserModel();
        $userModel->insert([
            'nama'        => $nama,
            'no_whatsapp' => $noWhatsapp,
            'email'       => $email,
            'password'    => $passwordTerenkripsi,
            'role'        => 'user' // Pendaftar dari halaman ini otomatis berstatus pelanggan ('user')
        ]);

        // Arahkan kembali ke halaman Masuk dengan pesan sukses berwarna hijau
        return redirect()->to('/')->with('success', 'Pendaftaran berhasil! Silakan masuk menggunakan akun baru Anda.');
    } 

    // =========================================================================
    // 3. MEMPROSES LOGIN PENGGUNA (TAB MASUK)
    // =========================================================================
    public function prosesLogin()
    {
        // mengambil input identitas (bisa beerupa email atau no whaatsapp) dan passwoard
        $loginId    = trim($this->request->getPost('login_id'));
        $password   = $this->request->getPost('password');
        
        // validasi sederhana agar tidak kosong 
        if (empty($loginId) || empty($password)) {
            return redirect()->to('/')->with('error', 'Email/No WhatsApp dan Password wajib diisi');
        }

        // mencari data pengguna di tabel 'user' supabase berdasarkan email atau no wa
        $userModel  = new UserModel();
        $user       = $userModel->where('email', $loginId)
                                ->orWhere('no_whatsapp', $loginId)
                                ->first();

        // jika data akun tidak ditemukan di database
        if (!$user) {
            return redirect()->to('/')->withInput()->with('error', 'Akun dengan Email atau No. WhatsApp tersebut tidak ditemukan.');
        }

        // mencocokkan password ketikan pengguna dengan password terenkripsi di database
        if (!$user) {
            return redirect()->to('/')->withInput()->with('error', 'Akun dengan Email atau No. WhatsApp tersebut tidak ditemukan.');
        }

        // JIKA LOGIN BERHASIL : simpan identitas pengguna dalam session browser
        session()->set([
            'user_id'     => $user['id'],
            'nama'        => $user['nama'],
            'no_whatsapp' => $user['no_whatsapp'],
            'email'       => $user['email'],
            'role'        => $user['role'],
            'isLoggedIn'  => true
        ]);

        // arahkan pengguna ke halaman dashboard sesuai peranya masing masing
        return $this->arahkanSesuaiRole($user['role']);
    }

    // =========================================================================
    // 4. FUNGSI BANTUAN PENGARAHAN ROLE & LOGOUT
    // =========================================================================
    private function arahkanSesuaiRole($role)
    {
        if ($role === 'super_admin' || $role === 'admin'){
            return redirect()->to('/admin/dashboard');
        } elseif ($role === 'kurir'){
            return redirect()->to('/kurir/tugas');
            }else{
            //default untuk pelanggan
            return redirect()->to('/user/home');
        }
    }
    
    public function logout()
    {
        // menghapus seluruh data sesi login dari browser dan kembali ke halaman awal
        session()->destroy();
        return redirect()->to('/')->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
    }
