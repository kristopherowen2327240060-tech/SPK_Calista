<?php

namespace Database\Seeders;

use App\Models\Instrumen;
use App\Models\Murid;
use Illuminate\Database\Seeder;

class MuridSeeder extends Seeder
{
    public function run(): void
    {
        $drum = Instrumen::where('nama_instrumen', 'Drum')->value('id_instrumen');
        $nama = ['D01' => 'Kevin', 'D02' => 'Hirzi', 'D03' => 'Muhammad Harits', 'D04' => 'Ibra Arsya', 'D05' => 'Nata', 'D06' => 'Made Gema'];

        foreach ($nama as $kode => $n) {
            Murid::firstOrCreate(['kode_murid' => $kode], ['nama_murid' => $n, 'id_instrumen' => $drum]);
        }
    }
}
