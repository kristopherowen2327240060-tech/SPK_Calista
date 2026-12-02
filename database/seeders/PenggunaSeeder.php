<?php

namespace Database\Seeders;

use App\Models\Murid;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Database\Seeder;

/** Akun contoh untuk pengujian otomatis saja. Tidak dijalankan oleh DatabaseSeeder: akun asli dibuat lewat `php artisan akun:buat` dan menu Kelola Akun. */
class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $peran = Peran::pluck('id_peran', 'nama_peran');
        $kevin = Murid::where('kode_murid', 'D01')->value('id_murid');

        foreach ([
            ['Yeni', 'admin@calistamusic.co', 'admin', null],
            ['Pemilik Yayasan', 'pemilik@calistamusic.co', 'pemilik', null],
            ['Guru Pengampu', 'guru@calistamusic.co', 'guru', null],
            ['Kevin', 'kevin@calistamusic.co', 'murid', $kevin],
        ] as [$nama, $email, $namaPeran, $idMurid]) {
            Pengguna::firstOrCreate(['email' => $email], [
                'nama' => $nama,
                'kata_sandi' => 'password',
                'id_peran' => $peran[$namaPeran],
                'id_murid' => $idMurid,
            ]);
        }
    }
}
