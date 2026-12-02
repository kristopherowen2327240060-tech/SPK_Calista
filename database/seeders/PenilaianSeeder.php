<?php

namespace Database\Seeders;

use App\Models\Kriteria;
use App\Models\Murid;
use App\Models\Penilaian;
use App\Models\PeriodeUjian;
use Illuminate\Database\Seeder;

class PenilaianSeeder extends Seeder
{
    public function run(): void
    {
        $periode = PeriodeUjian::aktif();

        // Nilai contoh C1-C4. C5 otomatis 1 sampai ada bukti yang disetujui.
        foreach ([
            'D01' => [4, 2, 3, 1], 'D02' => [5, 5, 3, 2], 'D03' => [3, 4, 4, 1],
            'D04' => [5, 2, 3, 4], 'D05' => [3, 4, 2, 1], 'D06' => [4, 5, 5, 2],
        ] as $kodeMurid => $daftar) {
            $murid = Murid::where('kode_murid', $kodeMurid)->first();

            foreach ($daftar as $i => $nilai) {
                $kriteria = Kriteria::where('kode_kriteria', 'C'.($i + 1))->first();
                if ($murid && $kriteria) {
                    Penilaian::firstOrCreate(
                        ['id_periode' => $periode->id_periode, 'id_murid' => $murid->id_murid, 'id_kriteria' => $kriteria->id_kriteria],
                        ['nilai' => $nilai],
                    );
                }
            }
        }
    }
}
