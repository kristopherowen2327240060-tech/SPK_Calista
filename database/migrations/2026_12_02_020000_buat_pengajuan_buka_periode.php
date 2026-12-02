<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan membuka kembali periode ujian yang sudah ditutup.
 * Diajukan admin, harus disetujui pemilik. Semua pengajuan tersimpan sebagai riwayat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_buka_periode', function (Blueprint $t) {
            $t->id('id_pengajuan');
            $t->foreignId('id_periode')->constrained('periode_ujian', 'id_periode')->restrictOnDelete();
            $t->foreignId('id_pengaju')->constrained('pengguna', 'id_pengguna')->restrictOnDelete();
            $t->text('alasan');
            $t->string('status', 12)->default('menunggu')->index(); // menunggu | disetujui | ditolak | dibatalkan
            $t->foreignId('id_pemeriksa')->nullable()->constrained('pengguna', 'id_pengguna')->restrictOnDelete();
            $t->text('catatan')->nullable();
            $t->timestamp('waktu_diputuskan')->nullable();
            $t->timestamp('dibuat_pada')->nullable();
            $t->timestamp('diubah_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_buka_periode');
    }
};
