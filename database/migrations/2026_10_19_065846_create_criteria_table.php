<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->string('code'); // Kode kriteria, misal: C1, C2
            $table->string('name'); // Nama kriteria, misal: Nilai Praktik, Kehadiran
            $table->double('weight'); // Bobot kriteria
            $table->enum('type', ['benefit', 'cost']); // Jenis kriteria: benefit atau cost
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criteria');
    }
};
