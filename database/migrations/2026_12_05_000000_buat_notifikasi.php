<?php

use App\Models\Notifikasi;
use App\Models\PeriodeUjian;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifikasi untuk akun murid: ucapan selamat bagi murid berprestasi (peringkat 1 per instrumen)
 * setiap kali sebuah periode ujian ditutup dan hasilnya menjadi final.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $t) {
            $t->id('id_notifikasi');
            $t->foreignId('id_murid')->constrained('murid', 'id_murid')->restrictOnDelete();
            $t->foreignId('id_periode')->constrained('periode_ujian', 'id_periode')->restrictOnDelete();
            $t->unsignedSmallInteger('peringkat');
            $t->double('nilai_preferensi');
            $t->string('judul');
            $t->text('pesan');
            $t->timestamp('dibaca_pada')->nullable();
            $t->timestamp('dibuat_pada')->nullable();
            $t->timestamp('diubah_pada')->nullable();
            $t->unique(['id_murid', 'id_periode']);
        });

        // Periode yang sudah ditutup sebelum fitur ini ada juga mendapat notifikasi
        PeriodeUjian::where('status', 'ditutup')->get()->each(fn ($p) => Notifikasi::kirimUntukPeriode($p));
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
