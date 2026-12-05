<?php

namespace App\Services;

use App\Models\Murid;
use App\Models\PeriodeUjian;

/**
 * Perhitungan hybrid SAW-TOPSIS, per kategori instrumen.
 *
 * SAW    : normalisasi matriks keputusan dan bobot kriteria.
 * TOPSIS : solusi ideal, jarak, dan nilai preferensi akhir (Vi).
 *
 * Dipakai bersama oleh halaman perankingan, laporan, dan dashboard agar hasilnya selalu sama.
 * Dihitung per periode ujian. Periode aktif: hanya murid aktif dengan nilai lengkap.
 * Periode yang sudah ditutup: semua murid yang punya nilai lengkap di periode itu (walaupun sekarang
 * sudah inactive), dengan bobot yang dibekukan saat penutupan, sehingga hasilnya tidak berubah.
 */
class SpkCalculator
{
    /** @return array<string, array> hasil per instrumen */
    public function calculate(?PeriodeUjian $periode = null): array
    {
        $periode ??= PeriodeUjian::aktif();
        $criteria = $periode->kriteria();
        $totalBobot = (float) $criteria->sum('bobot');

        if ($criteria->isEmpty() || $totalBobot <= 0) {
            return [];
        }

        $weights = $criteria->mapWithKeys(fn ($c) => [$c->id_kriteria => $c->bobot / $totalBobot])->all();
        $types = $criteria->mapWithKeys(fn ($c) => [$c->id_kriteria => $c->jenis])->all();

        $idPeriode = $periode->id_periode;

        return Murid::query()
            ->when($periode->isAktif(), fn ($q) => $q->active(), fn ($q) => $q->whereHas('penilaian', fn ($p) => $p->where('id_periode', $idPeriode)))
            ->with(['instrumen', 'penilaian' => fn ($q) => $q->where('id_periode', $idPeriode)])
            ->orderBy('kode_murid')->get()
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

            $info[$murid->id_murid] = ['id_murid' => $murid->id_murid, 'kode' => $murid->kode_murid, 'nama' => $murid->nama_murid];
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
