<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyesuaikan database dengan ERD (12 tabel berbahasa Indonesia).
 * Data lama dipindahkan dengan id yang sama, diperiksa jumlahnya, lalu tabel lama dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->buatTabel();
        $this->isiTabelAcuan();
        $this->pindahkanData();

        // Pemeriksaan sebelum tabel lama dihapus
        foreach (['users' => 'pengguna', 'students' => 'murid', 'criteria' => 'kriteria', 'achievements' => 'prestasi'] as $lama => $baru) {
            if (DB::table($lama)->count() !== DB::table($baru)->count()) {
                throw new RuntimeException("Jumlah data {$lama} dan {$baru} berbeda. Tabel lama tidak dihapus.");
            }
        }
        $unik = DB::table('evaluations')->select('student_id', 'criterion_id')->distinct()->get()->count();
        if ($unik !== DB::table('penilaian')->count()) {
            throw new RuntimeException('Jumlah data evaluations dan penilaian berbeda. Tabel lama tidak dihapus.');
        }

        foreach (['achievements', 'evaluations', 'users', 'students', 'criteria'] as $tabel) {
            Schema::drop($tabel);
        }
    }

    private function buatTabel(): void
    {
        Schema::create('peran', function (Blueprint $t) {
            $t->id('id_peran');
            $t->string('nama_peran', 20)->unique();
        });

        Schema::create('instrumen', function (Blueprint $t) {
            $t->id('id_instrumen');
            $t->string('nama_instrumen', 50)->unique();
        });

        Schema::create('murid', function (Blueprint $t) {
            $t->id('id_murid');
            $t->foreignId('id_instrumen')->constrained('instrumen', 'id_instrumen')->restrictOnDelete();
            $t->string('kode_murid', 50)->unique();
            $t->string('nama_murid');
            $t->string('status', 10)->default('active')->index();
            $t->timestamp('dibuat_pada')->nullable();
            $t->timestamp('diubah_pada')->nullable();
        });

        Schema::create('pengguna', function (Blueprint $t) {
            $t->id('id_pengguna');
            $t->foreignId('id_peran')->constrained('peran', 'id_peran')->restrictOnDelete();
            $t->foreignId('id_murid')->nullable()->unique()->constrained('murid', 'id_murid')->restrictOnDelete();
            $t->string('nama');
            $t->string('email')->unique();
            $t->string('kata_sandi');
            $t->timestamp('waktu_ganti_sandi')->nullable(); // kosong = masih kata sandi dari admin
            $t->boolean('status_aktif')->default(true);
            $t->timestamp('dibuat_pada')->nullable();
            $t->timestamp('diubah_pada')->nullable();
        });

        Schema::create('kriteria', function (Blueprint $t) {
            $t->id('id_kriteria');
            $t->string('kode_kriteria', 5)->unique();
            $t->string('nama_kriteria');
            $t->double('bobot');
            $t->enum('jenis', ['benefit', 'cost']);
        });

        Schema::create('penilaian', function (Blueprint $t) {
            $t->id('id_penilaian');
            $t->foreignId('id_murid')->constrained('murid', 'id_murid')->restrictOnDelete();
            $t->foreignId('id_kriteria')->constrained('kriteria', 'id_kriteria')->restrictOnDelete();
            $t->unsignedTinyInteger('nilai'); // 1-5
            $t->timestamp('dibuat_pada')->nullable();
            $t->timestamp('diubah_pada')->nullable();
            $t->unique(['id_murid', 'id_kriteria']);
        });

        Schema::create('indikator_c3', function (Blueprint $t) {
            $t->id('id_indikator');
            $t->string('nama_indikator', 100);
            $t->unsignedTinyInteger('urutan');
        });

        Schema::create('nilai_indikator_c3', function (Blueprint $t) {
            $t->id('id_nilai_indikator');
            $t->foreignId('id_penilaian')->constrained('penilaian', 'id_penilaian')->restrictOnDelete();
            $t->foreignId('id_indikator')->constrained('indikator_c3', 'id_indikator')->restrictOnDelete();
            $t->unsignedTinyInteger('nilai'); // 1-100
            $t->unique(['id_penilaian', 'id_indikator']);
        });

        Schema::create('tingkat_prestasi', function (Blueprint $t) {
            $t->id('id_tingkat');
            $t->string('nama_tingkat', 100);
            $t->unsignedTinyInteger('poin')->unique();
        });

        Schema::create('prestasi', function (Blueprint $t) {
            $t->id('id_prestasi');
            $t->foreignId('id_murid')->constrained('murid', 'id_murid')->restrictOnDelete();
            $t->foreignId('id_tingkat')->constrained('tingkat_prestasi', 'id_tingkat')->restrictOnDelete();
            $t->string('nama_acara');
            $t->string('penyelenggara')->nullable();
            $t->date('tanggal_acara');
            $t->text('keterangan')->nullable();
            $t->string('status', 10)->default('menunggu')->index(); // menunggu | disetujui | ditolak
            $t->timestamp('dibuat_pada')->nullable();
            $t->timestamp('diubah_pada')->nullable();
        });

        Schema::create('berkas_bukti', function (Blueprint $t) {
            $t->id('id_berkas');
            $t->foreignId('id_prestasi')->constrained('prestasi', 'id_prestasi')->restrictOnDelete();
            $t->string('jenis_bukti', 12); // sertifikat | foto | video
            $t->string('lokasi_berkas');
            $t->string('nama_berkas');
            $t->string('tipe_berkas');
            $t->unsignedInteger('revisi')->default(1);
            $t->unique(['id_prestasi', 'revisi']);
        });

        Schema::create('verifikasi_prestasi', function (Blueprint $t) {
            $t->id('id_verifikasi');
            $t->foreignId('id_prestasi')->constrained('prestasi', 'id_prestasi')->restrictOnDelete();
            $t->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->restrictOnDelete();
            $t->foreignId('id_tingkat')->nullable()->constrained('tingkat_prestasi', 'id_tingkat')->restrictOnDelete();
            $t->string('keputusan', 10); // disetujui | ditolak
            $t->text('catatan')->nullable();
            $t->timestamp('waktu_verifikasi')->nullable();
        });
    }

    private function isiTabelAcuan(): void
    {
        foreach (['admin', 'pemilik', 'guru', 'murid'] as $nama) {
            DB::table('peran')->insert(['nama_peran' => $nama]);
        }

        $instrumen = collect(['Drum', 'Piano', 'Keyboard', 'Gitar', 'Vokal', 'Electone', 'Bass', 'Biola'])
            ->merge(DB::table('students')->pluck('instrument')->map(fn ($i) => trim((string) $i) ?: 'Belum Ditentukan'))
            ->unique(fn ($i) => mb_strtolower($i));
        foreach ($instrumen as $nama) {
            DB::table('instrumen')->insert(['nama_instrumen' => $nama]);
        }

        foreach (['Kedisiplinan kehadiran', 'Etika & sopan santun', 'Progres belajar', 'Fokus & konsentrasi', 'Semangat mandiri'] as $i => $nama) {
            DB::table('indikator_c3')->insert(['id_indikator' => $i + 1, 'nama_indikator' => $nama, 'urutan' => $i + 1]);
        }

        foreach ([
            [5, 'Juara Tingkat Nasional / Internasional'],
            [4, 'Juara di Tingkat Kota / Provinsi'],
            [3, 'Peserta / Non-Juara dalam Lomba / Festival Eksternal'],
            [2, 'Tampil pada Acara Seni Musik Non-Kompetisi'],
            [1, 'Tidak Memiliki Prestasi / Keikutsertaan Eksternal'],
        ] as $i => [$poin, $nama]) {
            DB::table('tingkat_prestasi')->insert(['id_tingkat' => $i + 1, 'nama_tingkat' => $nama, 'poin' => $poin]);
        }
    }

    private function pindahkanData(): void
    {
        $peran = DB::table('peran')->pluck('id_peran', 'nama_peran');
        $instrumen = DB::table('instrumen')->get()->mapWithKeys(fn ($i) => [mb_strtolower($i->nama_instrumen) => $i->id_instrumen]);
        $tingkat = DB::table('tingkat_prestasi')->pluck('id_tingkat', 'poin');
        $status = ['pending' => 'menunggu', 'approved' => 'disetujui', 'rejected' => 'ditolak'];

        foreach (DB::table('students')->get() as $s) {
            DB::table('murid')->insert([
                'id_murid' => $s->id,
                'id_instrumen' => $instrumen[mb_strtolower(trim((string) $s->instrument) ?: 'Belum Ditentukan')],
                'kode_murid' => $s->student_code, 'nama_murid' => $s->name, 'status' => $s->status,
                'dibuat_pada' => $s->created_at, 'diubah_pada' => $s->updated_at,
            ]);
        }

        foreach (DB::table('users')->get() as $u) {
            DB::table('pengguna')->insert([
                'id_pengguna' => $u->id, 'id_peran' => $peran[$u->role], 'id_murid' => $u->student_id,
                'nama' => $u->name, 'email' => $u->email, 'kata_sandi' => $u->password,
                'waktu_ganti_sandi' => $u->password_changed_at, 'status_aktif' => $u->is_active,
                'dibuat_pada' => $u->created_at, 'diubah_pada' => $u->updated_at,
            ]);
        }

        $idC3 = null;
        foreach (DB::table('criteria')->get() as $c) {
            DB::table('kriteria')->insert([
                'id_kriteria' => $c->id, 'kode_kriteria' => strtoupper(trim($c->code)), 'nama_kriteria' => $c->name,
                'bobot' => $c->weight, 'jenis' => $c->type,
            ]);
            if (strtoupper(trim($c->code)) === 'C3') {
                $idC3 = $c->id;
            }
        }

        // Bila ada nilai ganda, yang terakhir diinput yang dipakai
        $penilaian = DB::table('evaluations')->orderBy('id')->get()->keyBy(fn ($e) => $e->student_id.'-'.$e->criterion_id);
        foreach ($penilaian as $e) {
            DB::table('penilaian')->insert([
                'id_penilaian' => $e->id, 'id_murid' => $e->student_id, 'id_kriteria' => $e->criterion_id,
                'nilai' => (int) round($e->score), 'dibuat_pada' => $e->created_at, 'diubah_pada' => $e->updated_at,
            ]);

            if ($e->criterion_id !== $idC3) {
                continue;
            }
            foreach (json_decode((string) $e->c3_details, true) ?: [] as $indikator => $nilai) {
                if ($nilai !== null && $nilai !== '' && in_array((int) $indikator, range(1, 5), true)) {
                    DB::table('nilai_indikator_c3')->insert([
                        'id_penilaian' => $e->id, 'id_indikator' => (int) $indikator, 'nilai' => (int) round((float) $nilai),
                    ]);
                }
            }
        }

        $admin = DB::table('pengguna')->where('id_peran', $peran['admin'])->orderBy('id_pengguna')->value('id_pengguna');
        foreach (DB::table('achievements')->get() as $a) {
            DB::table('prestasi')->insert([
                'id_prestasi' => $a->id, 'id_murid' => $a->student_id, 'id_tingkat' => $tingkat[$a->level],
                'nama_acara' => $a->event_name, 'penyelenggara' => $a->organizer, 'tanggal_acara' => $a->event_date,
                'keterangan' => $a->description, 'status' => $status[$a->status],
                'dibuat_pada' => $a->created_at, 'diubah_pada' => $a->updated_at,
            ]);
            DB::table('berkas_bukti')->insert([
                'id_prestasi' => $a->id, 'jenis_bukti' => $a->evidence_type, 'lokasi_berkas' => $a->file_path,
                'nama_berkas' => $a->file_name, 'tipe_berkas' => $a->file_mime, 'revisi' => $a->revision,
            ]);
            if ($a->status !== 'pending') {
                DB::table('verifikasi_prestasi')->insert([
                    'id_prestasi' => $a->id, 'id_pengguna' => $a->verified_by ?? $admin,
                    'id_tingkat' => $a->verified_level ? $tingkat[$a->verified_level] : null,
                    'keputusan' => $status[$a->status], 'catatan' => $a->admin_note, 'waktu_verifikasi' => $a->verified_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi ini tidak dapat dibatalkan. Pulihkan dari storage/app/private/backup/laravel_db_sebelum_erd.sql.');
    }
};
