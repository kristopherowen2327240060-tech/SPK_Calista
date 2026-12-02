<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Aman dijalankan ulang: hanya menambah yang belum ada. Peran, instrumen, indikator, dan tingkat diisi oleh migrasi. Akun pengguna tidak diisi di sini: buat lewat `php artisan akun:buat`. */
    public function run(): void
    {
        $this->call([
            KriteriaSeeder::class,
            MuridSeeder::class,
            PenilaianSeeder::class,
        ]);
    }
}
