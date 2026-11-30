<?php

namespace Database\Seeders;

use App\Models\Murid;
use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Database\Seeder;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $peran = Peran::pluck('id_peran', 'nama_peran');
        $kevin = Murid::where('kode_murid', 'D01')->value('id_murid');

        foreach ([
            ['Yeni', 'admin@spk.com', 'admin', null],
            ['Pemilik Yayasan', 'pemilik@spk.com', 'pemilik', null],
            ['Guru Pengampu', 'guru@spk.com', 'guru', null],
            ['Kevin', 'kevin@spk.com', 'murid', $kevin],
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
