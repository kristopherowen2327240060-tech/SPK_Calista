<?php

namespace App\Services;

use App\Models\Kriteria;
use App\Models\Murid;

/**
 * Perhitungan hybrid SAW-TOPSIS, per kategori instrumen.
 *
 * SAW    : normalisasi matriks keputusan dan bobot kriteria.
 * TOPSIS : solusi ideal, jarak, dan nilai preferensi akhir (Vi).
 *
 * Dipakai bersama oleh halaman perankingan, laporan, dan dashboard agar hasilnya selalu sama.
 * Hanya murid aktif dengan nilai lengkap yang ikut dihitung.
 */
class SpkCalculator
{
    /** @return array<string, array> hasil per instrumen */
    public function calculate(): array
    {
        $criteria = Kriteria::orderBy('kode_kriteria')->get();
        $totalBobot = (float) $criteria->sum('bobot');

        if ($criteria->isEmpty() || $totalBobot <= 0) {
            return [];
        }

        $weights = $criteria->mapWithKeys(fn ($c) => [$c->id_kriteria => $c->bobot / $totalBobot])->all();
        $types = $criteria->mapWithKeys(fn ($c) => [$c->id_kriteria => $c->jenis])->all();

        return Murid::active()->with('penilaian', 'instrumen')->orderBy('kode_murid')->get()
            ->groupBy(fn ($m) => $m->instrumen->nama_instrumen)
            ->sortKeys()
            ->map(fn ($murid) => $this->calculateGroup($murid, $criteria, $weights, $types))
            ->all();
    }

    private function calculateGroup($daftarMurid, $criteria, array $weights, array $types): array
    {
        $ids = $criteria->pluck('id_kriteria')->all();

        // 1. Matriks keputusan X
        $x = [];
        $info = [];
        $incomplete = [];

        foreach ($daftarMurid as $murid) {
            $scores = $murid->penilaian->pluck('nilai', 'id_kriteria');
            $missing = $criteria->filter(fn ($c) => ! $scores->has($c->id_kriteria))->pluck('kode_kriteria')->values()->all();

            if ($missing) {
                $incomplete[] = ['nama' => $murid->nama_murid, 'kode' => $murid->kode_murid, 'missing' => $missing];

                continue;
            }

            $info[$murid->id_murid] = ['kode' => $murid->kode_murid, 'nama' => $murid->nama_murid];
            foreach ($ids as $cid) {
                $x[$murid->id_murid][$cid] = (float) $scores[$cid];
            }
        }

        $result = [
            'criteria' => $criteria, 'weights' => $weights, 'info' => $info, 'incomplete' => $incomplete,
            'x' => $x, 'r' => [], 'y' => [], 'ideal_positive' => [], 'ideal_negative' => [], 'rankings' => [],
        ];

        if (! $x) {
            return $result;
        }

        // 2. Normalisasi SAW (R) dan matriks terbobot (Y = R x W)
        $r = $y = [];
        foreach ($ids as $cid) {
            $column = array_column($x, $cid);
            $max = max($column);
            $min = min($column);

            foreach ($x as $sid => $row) {
                $r[$sid][$cid] = $types[$cid] === 'cost'
                    ? ($row[$cid] > 0 ? $min / $row[$cid] : 0.0)
                    : ($max > 0 ? $row[$cid] / $max : 0.0);
                $y[$sid][$cid] = $r[$sid][$cid] * $weights[$cid];
            }
        }

        // 3. Solusi ideal. Normalisasi SAW sudah membalik kriteria cost
        //    (biaya terendah = 1), jadi nilai terbesar selalu yang terbaik.
        $positive = $negative = [];
        foreach ($ids as $cid) {
            $column = array_column($y, $cid);
            $positive[$cid] = max($column);
            $negative[$cid] = min($column);
        }

        // 4. Jarak D+, D- dan nilai preferensi TOPSIS
        $rankings = [];
        foreach ($y as $sid => $row) {
            $sumPositive = $sumNegative = 0.0;
            foreach ($ids as $cid) {
                $sumPositive += ($row[$cid] - $positive[$cid]) ** 2;
                $sumNegative += ($row[$cid] - $negative[$cid]) ** 2;
            }
            $dPlus = sqrt($sumPositive);
            $dMinus = sqrt($sumNegative);

            $rankings[] = $info[$sid] + [
                'saw_score' => array_sum($row),
                'd_plus' => $dPlus,
                'd_minus' => $dMinus,
                'preference' => ($dPlus + $dMinus) > 0 ? $dMinus / ($dPlus + $dMinus) : 0.0,
            ];
        }

        // 5. Peringkat: nilai preferensi tertinggi; bila seri dilihat skor SAW
        usort($rankings, fn ($a, $b) => [round($b['preference'], 10), round($b['saw_score'], 10)]
            <=> [round($a['preference'], 10), round($a['saw_score'], 10)]);

        foreach ($rankings as $i => $row) {
            $rankings[$i]['rank'] = $i + 1;
            $rankings[$i]['is_best'] = $i === 0;
        }

        return array_merge($result, [
            'r' => $r, 'y' => $y, 'rankings' => $rankings,
            'ideal_positive' => $positive, 'ideal_negative' => $negative,
        ]);
    }
}
