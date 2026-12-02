<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kode huruf per instrumen untuk membuat kode murid otomatis (Piano -> P01, P02, ...).
 * Kode murid yang sudah ada tidak diubah.
 */
return new class extends Migration
{
    private const KODE = [
        'drum' => 'D', 'piano' => 'P', 'keyboard' => 'K', 'gitar' => 'G',
        'vokal' => 'V', 'electone' => 'E', 'bass' => 'B', 'biola' => 'BL',
    ];

    public function up(): void
    {
        Schema::table('instrumen', function (Blueprint $t) {
            $t->string('kode_instrumen', 5)->nullable()->after('id_instrumen');
        });

        $dipakai = [];
        $instrumen = DB::table('instrumen')->orderBy('id_instrumen')->get();

        // Instrumen bawaan dulu, lalu instrumen lain mendapat kode yang belum dipakai
        foreach ($instrumen->sortBy(fn ($i) => isset(self::KODE[mb_strtolower($i->nama_instrumen)]) ? 0 : 1) as $i) {
            $kode = self::KODE[mb_strtolower($i->nama_instrumen)] ?? null;
            if (! $kode || in_array($kode, $dipakai, true)) {
                $kode = $this->kodeBebas($i->nama_instrumen, $dipakai);
            }
            $dipakai[] = $kode;
            DB::table('instrumen')->where('id_instrumen', $i->id_instrumen)->update(['kode_instrumen' => $kode]);
        }

        Schema::table('instrumen', function (Blueprint $t) {
            $t->unique('kode_instrumen');
        });
    }

    private function kodeBebas(string $nama, array $dipakai): string
    {
        $huruf = preg_replace('/[^A-Z]/', '', mb_strtoupper($nama)) ?: 'X';
        for ($n = 1; $n <= min(5, strlen($huruf)); $n++) {
            if (! in_array($kode = substr($huruf, 0, $n), $dipakai, true)) {
                return $kode;
            }
        }
        // Hanya huruf (tanpa angka) agar tidak tertukar dengan nomor urut kode murid
        foreach (range('A', 'Z') as $tambahan) {
            if (! in_array($kode = substr($huruf, 0, 1).$tambahan, $dipakai, true)) {
                return $kode;
            }
        }

        throw new RuntimeException("Tidak ada kode bebas untuk instrumen {$nama}.");
    }

    public function down(): void
    {
        Schema::table('instrumen', function (Blueprint $t) {
            $t->dropUnique(['kode_instrumen']);
            $t->dropColumn('kode_instrumen');
        });
    }
};
