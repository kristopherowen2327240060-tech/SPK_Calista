<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penilaian per periode ujian (misalnya Juni dan Desember).
 * Hanya satu periode yang aktif; periode yang sudah ditutup menjadi arsip/transkrip yang tidak bisa diubah.
 * Semua nilai dan bukti prestasi yang sudah ada dimasukkan ke periode pertama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_ujian', function (Blueprint $t) {
            $t->id('id_periode');
            $t->unsignedTinyInteger('bulan'); // 1-12
            $t->unsignedSmallInteger('tahun');
            $t->string('status', 10)->default('aktif')->index(); // aktif | ditutup
            $t->timestamp('ditutup_pada')->nullable();
            $t->timestamp('dibuat_pada')->nullable();
            $t->timestamp('diubah_pada')->nullable();
            $t->unique(['tahun', 'bulan']);
        });

        // Bobot kriteria dibekukan saat periode ditutup agar hasil perankingan lama tidak ikut berubah.
        Schema::create('bobot_periode', function (Blueprint $t) {
            $t->id('id_bobot_periode');
            $t->foreignId('id_periode')->constrained('periode_ujian', 'id_periode')->restrictOnDelete();
            $t->foreignId('id_kriteria')->constrained('kriteria', 'id_kriteria')->restrictOnDelete();
            $t->double('bobot');
            $t->enum('jenis', ['benefit', 'cost']);
            $t->unique(['id_periode', 'id_kriteria']);
        });

        $sekarang = now();
        $idPeriode = DB::table('periode_ujian')->insertGetId([
            'bulan' => $sekarang->month <= 6 ? 6 : 12,
            'tahun' => $sekarang->year,
            'status' => 'aktif',
            'dibuat_pada' => $sekarang,
            'diubah_pada' => $sekarang,
        ]);

        Schema::table('penilaian', function (Blueprint $t) {
            $t->foreignId('id_periode')->nullable()->after('id_penilaian')->constrained('periode_ujian', 'id_periode')->restrictOnDelete();
        });
        Schema::table('prestasi', function (Blueprint $t) {
            $t->foreignId('id_periode')->nullable()->after('id_prestasi')->constrained('periode_ujian', 'id_periode')->restrictOnDelete();
        });

        DB::table('penilaian')->update(['id_periode' => $idPeriode]);
        DB::table('prestasi')->update(['id_periode' => $idPeriode]);

        // Satu nilai per murid, per kriteria, per periode
        Schema::table('penilaian', function (Blueprint $t) {
            $t->index('id_murid'); // pengganti indeks unik lama untuk foreign key id_murid (MySQL)
        });
        Schema::table('penilaian', function (Blueprint $t) {
            $t->dropUnique(['id_murid', 'id_kriteria']);
            $t->unique(['id_periode', 'id_murid', 'id_kriteria']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi periode ujian tidak dapat dibatalkan karena nilai beberapa periode tidak bisa digabung kembali.');
    }
};
