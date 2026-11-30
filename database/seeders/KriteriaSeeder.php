<?php

namespace Database\Seeders;

use App\Models\Kriteria;
use Illuminate\Database\Seeder;

class KriteriaSeeder extends Seeder
{
    public function run(): void
    {
        // Bobot ternormalisasi (total 380): 18,42% | 21,05% | 21,05% | 15,79% | 23,68%
        foreach ([
            'C1' => ['Kemahiran Not Balok', 70],
            'C2' => ['Nilai Ujian', 80],
            'C3' => ['Penilaian Kinerja dari Guru', 80],
            'C4' => ['Tingkat Keaktifan Konser Internal', 60],
            'C5' => ['Prestasi Tambahan Eksternal', 90],
        ] as $kode => [$nama, $bobot]) {
            Kriteria::firstOrCreate(['kode_kriteria' => $kode], ['nama_kriteria' => $nama, 'bobot' => $bobot, 'jenis' => 'benefit']);
        }
    }
}
