<?php

namespace App\Models;

// memanggil class model bawaan CodeIgniter 4 yang sudah punya fitur CRUD otomatis
use CodeIgniter\Model;
class UserModel extends Model
{
    // menentukan nama tabel di database Suoabase yang dikelola oleh model ini
    protected $table            = 'users';

    // menentukan nama kolom kunci utama (primary key) pada tabel user
    protected $primaryKey       = 'id';

    // memberi tahu CI4 bahwa nilai 'id' diisi otomatis oleh database (identity)
    protected $useAutoIncrement = true;

    // mengatur hasil pengambilan data dari database agar berbentuk Array asosiatif ($user['nama'])
    protected $returnType       = 'array';

    // daftar keamanan kolom (mass assignment protection):
    // hanya kolom kolom di bawah ini yang di izinkan untuk di isi atau diubah lewat kode php
    protected $allowedFields = [
        'nama',
        'no_whatsapp',
        'email',
        'password',
        'role',
        'alamat_default'
    ];

    // dimatikan (false) karena di tabel supabase saya hanya membuat kolom 'created_at'
    // (yang sudah terisi otomatis oleh PostgreSQL via DEFAULT NOW()) tanpa kolom 'update_at'
    protected $useTimestamps    = false;
}