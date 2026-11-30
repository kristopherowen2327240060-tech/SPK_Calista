<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi: status murid/akun (pengganti fitur hapus), bukti prestasi C5,
 * dan bobot kriteria 70-80-80-60-90.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Dua kolom ini tercatat sudah dimigrasikan di sebagian database, padahal belum pernah dibuat.
        if (! Schema::hasColumn('evaluations', 'c3_details')) {
            Schema::table('evaluations', function (Blueprint $table) {
                $table->json('c3_details')->nullable()->after('score');
            });
        }

        if (! Schema::hasColumn('users', 'student_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('student_id')->nullable()->after('role')->constrained('students')->nullOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->string('status', 10)->default('active')->after('instrument')->index();
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->string('event_name');
            $table->string('organizer')->nullable();
            $table->date('event_date');
            $table->unsignedTinyInteger('level');                      // kategori pilihan murid (2-5)
            $table->unsignedTinyInteger('verified_level')->nullable(); // kategori hasil pemeriksaan admin
            $table->text('description')->nullable();
            $table->string('evidence_type', 12);                       // foto | video | sertifikat
            $table->string('file_path');
            $table->string('file_name');
            $table->string('file_mime');
            $table->string('status', 10)->default('pending')->index(); // pending | approved | rejected
            $table->text('admin_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->timestamps();
        });

        foreach ([
            'C1' => ['Kemahiran Not Balok', 70],
            'C2' => ['Nilai Ujian', 80],
            'C3' => ['Penilaian Kinerja dari Guru', 80],
            'C4' => ['Tingkat Keaktifan Konser Internal', 60],
            'C5' => ['Prestasi Tambahan Eksternal', 90],
        ] as $code => [$name, $weight]) {
            DB::table('criteria')->where('code', $code)
                ->update(['name' => $name, 'weight' => $weight, 'type' => 'benefit']);
        }

        DB::table('users')->where('role', 'siswa')->update(['role' => 'murid']);

        // Hubungkan akun murid lama ke data murid, hanya bila namanya cocok satu-satu.
        foreach (DB::table('users')->where('role', 'murid')->whereNull('student_id')->get() as $user) {
            $studentIds = DB::table('students')->where('name', $user->name)->pluck('id');
            $sameName = DB::table('users')->where('role', 'murid')->where('name', $user->name)->count();
            if ($studentIds->count() === 1 && $sameName === 1) {
                DB::table('users')->where('id', $user->id)->update(['student_id' => $studentIds->first()]);
            }
        }

        // Murid yang belum punya nilai C5 otomatis mendapat poin 1.
        $c5 = DB::table('criteria')->where('code', 'C5')->value('id');
        if ($c5) {
            $sudahAda = DB::table('evaluations')->where('criterion_id', $c5)->pluck('student_id');
            foreach (DB::table('students')->whereNotIn('id', $sudahAda)->pluck('id') as $id) {
                DB::table('evaluations')->insert([
                    'student_id' => $id, 'criterion_id' => $c5, 'score' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('achievements');
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
