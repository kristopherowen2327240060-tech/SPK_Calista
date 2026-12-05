<?php

namespace Tests\Feature;

use App\Models\Instrumen;
use App\Models\Kriteria;
use App\Models\Murid;
use App\Models\PengajuanBukaPeriode;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\Peran;
use App\Models\PeriodeUjian;
use App\Models\Prestasi;
use App\Models\TingkatPrestasi;
use App\Services\SpkCalculator;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PenggunaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SpkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, PenggunaSeeder::class]);
        Storage::fake('local');
    }

    private function user(string $role): Pengguna
    {
        return Pengguna::whereRelation('peran', 'nama_peran', $role)->firstOrFail();
    }

    private function tingkat(int $poin): int
    {
        return TingkatPrestasi::where('poin', $poin)->firstOrFail()->id_tingkat;
    }

    private function png(string $name = 'bukti.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'nama_acara' => 'Festival Drum', 'tanggal_acara' => '2026-01-10', 'id_tingkat' => $this->tingkat(4),
            'jenis_bukti' => 'foto', 'file' => $this->png(),
        ];
    }

    private function submit(array $extra = []): Prestasi
    {
        $this->actingAs($this->user('murid'))->post('/spk/my-achievements', $this->payload($extra))->assertSessionHasNoErrors();

        return Prestasi::latest('id_prestasi')->firstOrFail();
    }

    private function c5(Murid $student): float
    {
        return (float) Penilaian::where('id_murid', $student->id_murid)
            ->where('id_kriteria', Kriteria::where('kode_kriteria', 'C5')->value('id_kriteria'))->value('nilai');
    }

    public function test_bobot_sesuai_proposal(): void
    {
        $total = Kriteria::sum('bobot');
        $percent = Kriteria::orderBy('kode_kriteria')->get()->map(fn ($c) => round($c->bobot / $total * 100, 2))->all();
        $this->assertSame([18.42, 21.05, 21.05, 15.79, 23.68], $percent);
    }

    public function test_hasil_hybrid_saw_topsis_sama_dengan_hitung_manual(): void
    {
        // Implementasi pembanding yang ditulis terpisah dari SpkCalculator.
        $x = ['D01' => [4, 2, 3, 1, 1], 'D02' => [5, 5, 3, 2, 1], 'D03' => [3, 4, 4, 1, 1], 'D04' => [5, 2, 3, 4, 1], 'D05' => [3, 4, 2, 1, 1], 'D06' => [4, 5, 5, 2, 1]];
        $w = [70 / 380, 80 / 380, 80 / 380, 60 / 380, 90 / 380];
        $max = [5, 5, 5, 4, 1];
        $min = [3, 2, 2, 1, 1];

        $expected = [];
        foreach ($x as $code => $row) {
            $p = $n = 0;
            foreach ($row as $j => $v) {
                $y = $v / $max[$j] * $w[$j];
                $p += ($y - $w[$j]) ** 2;
                $n += ($y - $min[$j] / $max[$j] * $w[$j]) ** 2;
            }
            $expected[$code] = round(sqrt($n) / (sqrt($n) + sqrt($p)), 6);
        }
        arsort($expected);

        $rankings = app(SpkCalculator::class)->calculate()['Drum']['rankings'];
        $actual = [];
        foreach ($rankings as $row) {
            $actual[$row['kode']] = round($row['preference'], 6);
        }
        $this->assertSame($expected, $actual);
    }

    public function test_murid_inactive_dan_nilai_tidak_lengkap_tidak_dihitung(): void
    {
        Murid::where('kode_murid', 'D06')->update(['status' => 'inactive']);
        Murid::create(['kode_murid' => 'D07', 'nama_murid' => 'Baru', 'id_instrumen' => 1]);

        $group = app(SpkCalculator::class)->calculate()['Drum'];
        $this->assertCount(5, $group['rankings']);
        $this->assertNotContains('D06', array_column($group['rankings'], 'kode'));
        $this->assertSame(['C1', 'C2', 'C3', 'C4'], $group['incomplete'][0]['missing']);
    }

    public function test_tidak_ada_rute_hapus(): void
    {
        $delete = collect(Route::getRoutes())->filter(fn ($r) => in_array('DELETE', $r->methods(), true));
        $this->assertCount(0, $delete);

        $student = Murid::first();
        $this->actingAs($this->user('admin'))->delete("/spk/students/{$student->id_murid}")->assertStatus(405);
        $this->assertModelExists($student);
    }

    public function test_admin_mengubah_status_murid(): void
    {
        $student = Murid::where('kode_murid', 'D02')->first();
        $this->actingAs($this->user('admin'))->put("/spk/students/{$student->id_murid}", [
            'kode_murid' => 'D02', 'nama_murid' => 'Hirzi', 'id_instrumen' => 1, 'status' => 'inactive',
        ])->assertSessionHasNoErrors();
        $this->assertSame('inactive', $student->fresh()->status);
        $this->assertGreaterThan(0, $student->penilaian()->count());
    }

    public function test_tanpa_bukti_c5_bernilai_satu(): void
    {
        $student = Murid::create(['kode_murid' => 'P01', 'nama_murid' => 'Baru', 'id_instrumen' => 2]);
        $this->assertSame(1.0, $this->c5($student));
    }

    public function test_alur_bukti_c5(): void
    {
        $murid = $this->user('murid');
        $admin = $this->user('admin');

        $a = $this->submit();
        $this->assertSame('menunggu', $a->status);
        Storage::disk('local')->assertExists($a->berkasTerakhir->lokasi_berkas);
        $this->assertSame(1.0, $this->c5($murid->murid), 'bukti yang belum diperiksa tidak mengubah nilai');

        // Admin menyetujui dengan kategori yang disesuaikan
        $this->actingAs($admin)->put("/spk/achievements/{$a->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(3), 'revisi' => 1])->assertSessionHasNoErrors();
        $this->assertSame(3.0, $this->c5($murid->murid));

        // Bukti lain yang lebih tinggi dipakai; yang lebih rendah tidak menurunkan
        $b = $this->submit(['id_tingkat' => $this->tingkat(5)]);
        $this->actingAs($admin)->put("/spk/achievements/{$b->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(5), 'revisi' => 1]);
        $c = $this->submit(['id_tingkat' => $this->tingkat(2)]);
        $this->actingAs($admin)->put("/spk/achievements/{$c->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(2), 'revisi' => 1]);
        $this->assertSame(5.0, $this->c5($murid->murid));

        // Keputusan diubah menjadi ditolak (riwayat pemeriksaan tetap tersimpan): kembali ke yang tertinggi berikutnya
        $this->actingAs($admin)->put("/spk/achievements/{$b->id_prestasi}/verify", ['keputusan' => 'ditolak', 'revisi' => 1])->assertSessionHasErrors('catatan');
        $this->actingAs($admin)->put("/spk/achievements/{$b->id_prestasi}/verify", ['keputusan' => 'ditolak', 'catatan' => 'Nama tidak cocok', 'revisi' => 1]);
        $this->assertSame(3.0, $this->c5($murid->murid));
    }

    public function test_bukti_ditolak_bisa_diperbaiki_dan_versi_lama_tidak_bisa_disetujui(): void
    {
        $a = $this->submit();
        $admin = $this->user('admin');
        $this->actingAs($admin)->put("/spk/achievements/{$a->id_prestasi}/verify", ['keputusan' => 'ditolak', 'catatan' => 'Buram', 'revisi' => 1]);

        $old = $a->berkasTerakhir->lokasi_berkas;
        $this->actingAs($this->user('murid'))->put("/spk/my-achievements/{$a->id_prestasi}", $this->payload(['id_tingkat' => $this->tingkat(2)]))->assertSessionHasNoErrors();
        $this->assertSame('menunggu', $a->fresh()->status);
        Storage::disk('local')->assertExists($old);

        $this->actingAs($admin)->put("/spk/achievements/{$a->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(4), 'revisi' => 1])->assertSessionHas('error');
        $this->assertSame('menunggu', $a->fresh()->status);

        $this->actingAs($admin)->put("/spk/achievements/{$a->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(2), 'revisi' => 2]);
        $this->actingAs($this->user('murid'))->put("/spk/my-achievements/{$a->id_prestasi}", $this->payload())->assertForbidden();
    }

    public function test_validasi_berkas_dan_tingkat(): void
    {
        $this->actingAs($this->user('murid'));
        $this->post('/spk/my-achievements', $this->payload(['id_tingkat' => $this->tingkat(1)]))->assertSessionHasErrors('id_tingkat');
        $this->post('/spk/my-achievements', $this->payload(['jenis_bukti' => 'video']))->assertSessionHasErrors('file');

        // Berkas sungguhan (bukan fake) agar tipe diperiksa dari isinya, bukan dari namanya.
        $path = tempnam(sys_get_temp_dir(), 'spk');
        file_put_contents($path, '<?php echo 1;');
        $this->post('/spk/my-achievements', $this->payload(['file' => new UploadedFile($path, 'x.png', null, null, true)]))->assertSessionHasErrors('file');
        $this->post('/spk/my-achievements', $this->payload(['file' => UploadedFile::fake()->create('besar.png', 36 * 1024, 'image/png')]))->assertSessionHasErrors('file');
        $this->assertSame(0, Prestasi::count());
    }

    public function test_hak_akses_bukti(): void
    {
        $a = $this->submit();
        $other = Pengguna::factory()->create(['id_murid' => Murid::where('kode_murid', 'D02')->value('id_murid')]);

        $this->actingAs($this->user('murid'))->get("/spk/achievements/{$a->id_prestasi}/file")->assertOk();
        $this->actingAs($this->user('admin'))->get("/spk/achievements/{$a->id_prestasi}/file")->assertOk();
        $this->actingAs($this->user('pemilik'))->get("/spk/achievements/{$a->id_prestasi}/file")->assertOk();
        $this->actingAs($this->user('guru'))->get("/spk/achievements/{$a->id_prestasi}/file")->assertForbidden();
        $this->actingAs($other)->get("/spk/achievements/{$a->id_prestasi}/file")->assertForbidden();
        $this->actingAs($other)->put("/spk/my-achievements/{$a->id_prestasi}", $this->payload())->assertForbidden();

        foreach (['murid', 'guru', 'pemilik'] as $role) {
            $this->actingAs($this->user($role))->put("/spk/achievements/{$a->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(5), 'revisi' => 1])->assertForbidden();
        }
    }

    public function test_murid_inactive_tidak_bisa_kirim_bukti(): void
    {
        $murid = $this->user('murid');
        $murid->murid->update(['status' => 'inactive']);
        $this->actingAs($murid->fresh())->post('/spk/my-achievements', $this->payload())->assertForbidden();
        $this->get('/spk/my-grades')->assertOk();
    }

    public function test_c3_dan_c5_tidak_bisa_diisi_manual(): void
    {
        $student = Murid::first();
        $before = $student->penilaian()->pluck('nilai', 'id_kriteria');
        $scores = Kriteria::pluck('id_kriteria')->mapWithKeys(fn ($id) => [$id => 5])->all();
        $this->actingAs($this->user('admin'))->put("/spk/evaluations/{$student->id_murid}", ['nilai' => $scores])->assertSessionHasNoErrors();

        $after = $student->penilaian()->pluck('nilai', 'id_kriteria');
        foreach (Kriteria::all() as $c) {
            $this->assertEquals($c->isOtomatis() ? $before[$c->id_kriteria] : 5, $after[$c->id_kriteria], $c->kode_kriteria);
        }
    }

    public function test_guru_mengisi_c3(): void
    {
        $student = Murid::first();
        $this->actingAs($this->user('guru'))->post('/spk/evaluations/c3', ['indikator' => [$student->id_murid => [1 => 90, 2 => 85, 3 => 80, 4 => 80, 5 => 85]]])->assertSessionHasNoErrors();
        $eval = $student->penilaian()->whereHas('kriteria', fn ($q) => $q->where('kode_kriteria', 'C3'))->first();
        $this->assertEquals(4, $eval->nilai);
        $this->assertCount(5, $eval->nilaiIndikator);
    }

    public function test_tidak_ada_halaman_register(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['nama' => 'X', 'email' => 'x@x.com'])->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('Daftar akun');
    }

    public function test_semua_role_bisa_mengganti_kata_sandi(): void
    {
        foreach (['admin', 'pemilik', 'guru', 'murid'] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->get('/spk/password')->assertOk();

            $new = ['password' => 'sandi-baru-1', 'password_confirmation' => 'sandi-baru-1'];
            $this->put('/spk/password', $new + ['current_password' => 'salah'])->assertSessionHasErrors('current_password');
            $this->put('/spk/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password');
            $this->put('/spk/password', $new + ['current_password' => 'password'])->assertSessionHasNoErrors();
            $this->assertNotNull($user->fresh()->waktu_ganti_sandi);

            $this->post('/logout');
            $this->post('/login', ['email' => $user->email, 'password' => 'password']);
            $this->assertGuest();
            $this->post('/login', ['email' => $user->email, 'password' => 'sandi-baru-1']);
            $this->assertAuthenticatedAs($user->fresh());
            $this->post('/logout');
        }
    }

    public function test_kata_sandi_dari_admin_ditandai_sebagai_awal(): void
    {
        $data = ['nama' => 'Guru Baru', 'email' => 'g@calistamusic.co', 'role' => 'guru', 'status_aktif' => 1];
        $this->actingAs($this->user('admin'))
            ->post('/spk/users', $data + ['password' => 'awal123', 'waktu_ganti_sandi' => '2026-01-01'])->assertSessionHasNoErrors();

        $guru = Pengguna::where('email', 'g@calistamusic.co')->first();
        $this->assertTrue($guru->usesInitialPassword());
        $this->actingAs($guru)->get('/spk/dashboard')->assertSee('kata sandi dari admin');

        $guru->update(['waktu_ganti_sandi' => now()]);
        $this->actingAs($guru)->get('/spk/dashboard')->assertDontSee('kata sandi dari admin');

        $this->actingAs($this->user('admin'))->put("/spk/users/{$guru->id_pengguna}", $data + ['password' => 'reset123']);
        $this->assertTrue($guru->fresh()->usesInitialPassword());
    }

    public function test_sesi_lain_diakhiri(): void
    {
        config(['session.driver' => 'database']);
        $guru = $this->user('guru');
        foreach (['a', 'b'] as $id) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $guru->id_pengguna, 'payload' => '', 'last_activity' => time()]);
        }
        $guru->endSessions('a');
        $this->assertSame(['a'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_murid_hanya_melihat_transkrip_sendiri(): void
    {
        $this->actingAs($this->user('murid'))->get('/spk/my-grades?id_murid=2')
            ->assertOk()->assertSee('D01')->assertSee('Rata-rata nilai')->assertDontSee('Hirzi')->assertDontSee('D02');
        foreach (['admin', 'pemilik', 'guru'] as $role) {
            $this->actingAs($this->user($role))->get('/spk/my-grades')->assertForbidden();
        }
    }

    public function test_nilai_c1_c2_c4_hanya_boleh_1_sampai_5(): void
    {
        $student = Murid::first();
        $manual = Kriteria::all()->reject->isOtomatis();
        foreach ([0, 6, 2.5, 100, ''] as $bad) {
            $this->actingAs($this->user('admin'))
                ->put("/spk/evaluations/{$student->id_murid}", ['nilai' => $manual->mapWithKeys(fn ($c) => [$c->id_kriteria => $bad])->all()])
                ->assertSessionHasErrors($manual->map(fn ($c) => "nilai.{$c->id_kriteria}")->values()->all());
        }
    }

    public function test_hasil_c3_selalu_1_sampai_5(): void
    {
        $student = Murid::first();
        foreach ([1 => 1, 59 => 1, 60 => 2, 70 => 3, 80 => 4, 90 => 5, 100 => 5] as $input => $expected) {
            $this->actingAs($this->user('guru'))->post('/spk/evaluations/c3', ['indikator' => [$student->id_murid => array_fill(1, 5, $input)]]);
            $this->assertEquals($expected, $student->penilaian()->whereHas('kriteria', fn ($q) => $q->where('kode_kriteria', 'C3'))->value('nilai'));
        }
    }

    public function test_perintah_reset_sandi(): void
    {
        $email = $this->user('admin')->email;
        $q = 'Kata sandi baru (minimal 8 karakter, tidak terlihat saat diketik)';
        $this->artisan('akun:sandi', ['email' => $email])->expectsQuestion($q, 'pendek')->assertFailed();
        $this->artisan('akun:sandi', ['email' => $email])->expectsQuestion($q, 'sandi-baru-1')->expectsQuestion('Ulangi kata sandi baru', 'beda')->assertFailed();
        $this->artisan('akun:sandi', ['email' => $email])->expectsQuestion($q, 'sandi-baru-1')->expectsQuestion('Ulangi kata sandi baru', 'sandi-baru-1')->assertSuccessful();

        $this->post('/login', ['email' => $email, 'password' => 'sandi-baru-1'])->assertRedirect('/spk/dashboard');
    }

    public function test_hanya_guru_yang_bisa_input_c3(): void
    {
        $student = Murid::first();
        $score = fn () => $student->penilaian()->whereHas('kriteria', fn ($q) => $q->where('kode_kriteria', 'C3'))->value('nilai');
        $before = $score();

        foreach (['admin', 'pemilik', 'murid'] as $role) {
            $this->actingAs($this->user($role))->get('/spk/evaluations/c3')->assertForbidden();
            $this->post('/spk/evaluations/c3', ['indikator' => [$student->id_murid => array_fill(1, 5, 100)]])->assertForbidden();
            $this->assertEquals($before, $score());
        }
        foreach (['admin', 'pemilik'] as $role) {
            $this->actingAs($this->user($role))->get('/spk/evaluations')->assertOk()->assertDontSee('Input nilai C3', false)->assertDontSee('Input Nilai C3', false);
        }

        $this->actingAs($this->user('guru'))->get('/spk/evaluations')->assertSee('Input nilai C3');
        $this->get('/spk/evaluations/c3')->assertOk();
    }

    public function test_riwayat_berkas_dan_pemeriksaan_tersimpan(): void
    {
        $admin = $this->user('admin');
        $a = $this->submit();
        $url = "/spk/achievements/{$a->id_prestasi}/verify";
        $this->actingAs($admin)->put($url, ['keputusan' => 'ditolak', 'catatan' => 'Buram', 'revisi' => 1]);

        // Kirim ulang tanpa mengganti berkas tetap menjadi revisi baru
        $tanpaBerkas = array_diff_key($this->payload(['id_tingkat' => $this->tingkat(3)]), ['file' => 1]);
        $this->actingAs($this->user('murid'))->put("/spk/my-achievements/{$a->id_prestasi}", $tanpaBerkas)->assertSessionHasNoErrors();
        $this->assertNull($a->fresh()->hasil());
        $this->get('/spk/my-achievements')->assertOk()->assertDontSee('Buram');

        $this->actingAs($admin)->put($url, ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(3), 'revisi' => 2]);
        $this->assertSame([1, 2], $a->berkas()->orderBy('revisi')->pluck('revisi')->all());
        $this->assertSame(['ditolak', 'disetujui'], $a->verifikasi()->orderBy('id_verifikasi')->pluck('keputusan')->all());
        $this->assertSame(3.0, $this->c5($a->murid));
    }

    public function test_tabel_sesuai_erd(): void
    {
        foreach (['peran', 'pengguna', 'murid', 'instrumen', 'kriteria', 'penilaian', 'indikator_c3', 'nilai_indikator_c3', 'prestasi', 'tingkat_prestasi', 'berkas_bukti', 'verifikasi_prestasi'] as $tabel) {
            $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable($tabel), $tabel);
        }
        foreach (['users', 'students', 'criteria', 'evaluations', 'achievements'] as $lama) {
            $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable($lama), $lama);
        }
    }

    public function test_akun_inactive_tidak_bisa_masuk(): void
    {
        $guru = $this->user('guru');
        $guru->update(['status_aktif' => false]);
        $this->post('/login', ['email' => $guru->email, 'password' => 'password'])->assertSessionHas('error');
        $this->assertGuest();
        $this->actingAs($guru)->get('/spk/dashboard')->assertRedirect('/login');
    }

    public function test_semua_halaman_terbuka_per_role(): void
    {
        $a = $this->submit();
        $student = Murid::first();
        $read = ['/spk/dashboard', '/spk/criteria', '/spk/students?status=all', '/spk/evaluations', '/spk/calculate', '/spk/report'];
        $manage = ['/spk/users', '/spk/achievements?status=all', "/spk/achievements/{$a->id_prestasi}", '/spk/evaluations/create', "/spk/evaluations/{$student->id_murid}/edit"];

        foreach (['admin', 'pemilik', 'guru'] as $role) {
            $this->actingAs($this->user($role));
            foreach ($read as $url) {
                $this->get($url)->assertOk();
            }
            foreach ($manage as $url) {
                $this->get($url)->assertStatus($role === 'guru' ? 403 : 200);
            }
        }

        $this->actingAs($this->user('murid'));
        foreach (['/spk/my-grades', '/spk/my-achievements', '/spk/my-achievements/create', "/spk/my-achievements/{$a->id_prestasi}/edit"] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/spk/dashboard')->assertForbidden();
    }

    public function test_hanya_email_calistamusic_yang_bisa_login_dan_dibuat(): void
    {
        // Akun lama dengan domain lain tetap ditolak walaupun kata sandinya benar
        Pengguna::factory()->create(['email' => 'lama@spk.com']);
        $this->post('/login', ['email' => 'lama@spk.com', 'password' => 'password'])->assertSessionHas('error');
        $this->assertGuest();

        $this->post('/login', ['email' => 'ADMIN@CalistaMusic.co', 'password' => 'password'])->assertRedirect('/spk/dashboard');
        $this->post('/logout');

        $data = ['nama' => 'Guru Luar', 'role' => 'guru', 'status_aktif' => 1, 'password' => 'rahasia1'];
        $this->actingAs($this->user('admin'))->post('/spk/users', $data + ['email' => 'guru@gmail.com'])->assertSessionHasErrors('email');
        $this->actingAs($this->user('admin'))->post('/spk/users', $data + ['email' => 'guru@calistamusic.co.id'])->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('pengguna', ['nama' => 'Guru Luar']);
    }

    public function test_perintah_buat_akun(): void
    {
        Pengguna::query()->delete();
        $ask = fn ($cmd, $email) => $cmd->expectsQuestion('Nama lengkap', 'Yeni')
            ->expectsQuestion('Email (@calistamusic.co)', $email)->expectsChoice('Role', 'admin', ['admin', 'pemilik', 'guru', 'murid']);

        $ask($this->artisan('akun:buat'), 'yeni@gmail.com')->assertFailed();
        $ask($this->artisan('akun:buat'), 'Yeni@calistamusic.co')
            ->expectsQuestion('Kata sandi (minimal 8 karakter, tidak terlihat saat diketik)', 'sandi-admin-1')
            ->expectsQuestion('Ulangi kata sandi', 'sandi-admin-1')->assertSuccessful();

        $this->post('/login', ['email' => 'yeni@calistamusic.co', 'password' => 'sandi-admin-1'])->assertRedirect('/spk/dashboard');
    }

    // ============================== PERIODE UJIAN ==============================

    private function nilaiPeriode(PeriodeUjian $periode, Murid $murid): array
    {
        return Penilaian::where('id_periode', $periode->id_periode)->where('id_murid', $murid->id_murid)
            ->pluck('nilai', 'id_kriteria')->all();
    }

    private function bukaPeriodeBaru(): PeriodeUjian
    {
        $lama = PeriodeUjian::aktif();
        $berikut = $lama->bulan <= 6 ? ['bulan' => 12, 'tahun' => $lama->tahun] : ['bulan' => 6, 'tahun' => $lama->tahun + 1];
        $this->actingAs($this->user('admin'))->post('/spk/periods', $berikut)->assertSessionHasNoErrors()->assertSessionHas('success');

        return PeriodeUjian::aktif();
    }

    public function test_membuka_periode_baru_mengunci_nilai_lama(): void
    {
        $lama = PeriodeUjian::aktif();
        $murid = Murid::where('kode_murid', 'D01')->firstOrFail();
        $nilaiLama = $this->nilaiPeriode($lama, $murid);
        $ringkas = fn ($hasil) => collect($hasil)->map(fn ($g) => [$g['weights'], $g['rankings']])->all();
        $hasilLama = $ringkas((new SpkCalculator)->calculate($lama));
        $this->assertNotEmpty($nilaiLama);

        $baru = $this->bukaPeriodeBaru();
        $lama->refresh();
        $this->assertFalse($lama->isAktif());
        $this->assertNotSame($lama->id_periode, $baru->id_periode);
        $this->assertSame(1, PeriodeUjian::where('status', 'aktif')->count());

        // Periode baru: hanya C5 = 1, nilai lain kosong
        $c5 = Kriteria::where('kode_kriteria', 'C5')->value('id_kriteria');
        $this->assertSame([$c5 => 1], $this->nilaiPeriode($baru, $murid));

        // Input nilai masuk ke periode baru; nilai lama tidak berubah
        $manual = Kriteria::all()->reject->isOtomatis()->mapWithKeys(fn ($c) => [$c->id_kriteria => 5])->all();
        $this->actingAs($this->user('admin'))->post('/spk/evaluations', ['id_murid' => $murid->id_murid, 'nilai' => $manual])->assertSessionHasNoErrors();
        $this->actingAs($this->user('admin'))->put("/spk/evaluations/{$murid->id_murid}", ['nilai' => $manual])->assertSessionHasNoErrors();
        $this->assertSame($nilaiLama, $this->nilaiPeriode($lama, $murid));
        $this->assertSame(5, $this->nilaiPeriode($baru, $murid)[array_key_first($manual)]);

        // Mengubah bobot tidak mengubah perankingan periode lama
        $k = Kriteria::orderBy('kode_kriteria')->first();
        $this->actingAs($this->user('admin'))->put("/spk/criteria/{$k->id_kriteria}", ['nama_kriteria' => $k->nama_kriteria, 'bobot' => 90, 'jenis' => $k->jenis]);
        $this->assertEquals($hasilLama, $ringkas((new SpkCalculator)->calculate($lama->fresh())));

        // Murid yang sekarang inactive tetap ada di perankingan periode lama
        $murid->update(['status' => 'inactive']);
        $nama = collect((new SpkCalculator)->calculate($lama->fresh()))->flatMap(fn ($g) => array_column($g['rankings'], 'kode'));
        $this->assertContains('D01', $nama->all());
    }

    public function test_c3_guru_masuk_ke_periode_aktif(): void
    {
        $lama = PeriodeUjian::aktif();
        $murid = Murid::where('kode_murid', 'D01')->firstOrFail();
        $c3 = Kriteria::where('kode_kriteria', 'C3')->value('id_kriteria');

        $this->actingAs($this->user('guru'))->post('/spk/evaluations/c3', ['indikator' => [$murid->id_murid => [1 => 95, 2 => 95]]]);
        $this->assertSame(5, $this->nilaiPeriode($lama, $murid)[$c3]);

        $baru = $this->bukaPeriodeBaru();
        $this->actingAs($this->user('guru'))->post('/spk/evaluations/c3', ['indikator' => [$murid->id_murid => [1 => 50]]]);
        $this->assertSame(1, $this->nilaiPeriode($baru, $murid)[$c3]);
        $this->assertSame(5, $this->nilaiPeriode($lama, $murid)[$c3], 'nilai C3 periode lama tetap');
        $this->assertSame(2, Penilaian::where('id_periode', $lama->id_periode)->where('id_kriteria', $c3)->firstOrFail()->nilaiIndikator()->count());
    }

    public function test_bukti_prestasi_per_periode(): void
    {
        $murid = $this->user('murid')->murid;
        $admin = $this->user('admin');
        $c5 = Kriteria::where('kode_kriteria', 'C5')->value('id_kriteria');
        $lama = PeriodeUjian::aktif();

        $disetujui = $this->submit();
        $this->actingAs($admin)->put("/spk/achievements/{$disetujui->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(4), 'revisi' => 1]);
        $menunggu = $this->submit();
        $this->assertSame(4, $this->nilaiPeriode($lama, $murid)[$c5]);

        $baru = $this->bukaPeriodeBaru();
        $this->assertSame(1, $this->nilaiPeriode($baru, $murid)[$c5], 'periode baru mulai dari C5 = 1');

        // Bukti periode lama terkunci untuk admin dan murid
        $this->actingAs($admin)->put("/spk/achievements/{$menunggu->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(5), 'revisi' => 1])->assertSessionHas('error');
        $this->assertSame('menunggu', $menunggu->fresh()->status);
        $this->actingAs($this->user('murid'))->get("/spk/my-achievements/{$menunggu->id_prestasi}/edit")->assertForbidden();
        $this->assertSame(4, $this->nilaiPeriode($lama, $murid)[$c5]);

        // Bukti baru hanya menaikkan C5 periode baru
        $b = $this->submit(['id_tingkat' => $this->tingkat(5)]);
        $this->assertSame($baru->id_periode, $b->id_periode);
        $this->actingAs($admin)->put("/spk/achievements/{$b->id_prestasi}/verify", ['keputusan' => 'disetujui', 'id_tingkat' => $this->tingkat(5), 'revisi' => 1]);
        $this->assertSame(5, $this->nilaiPeriode($baru, $murid)[$c5]);
        $this->assertSame(4, $this->nilaiPeriode($lama, $murid)[$c5]);
    }

    public function test_aturan_periode_baru(): void
    {
        $aktif = PeriodeUjian::aktif();
        $admin = $this->user('admin');

        // Tidak boleh sama atau sebelum periode berjalan
        $this->actingAs($admin)->post('/spk/periods', ['bulan' => $aktif->bulan, 'tahun' => $aktif->tahun])->assertSessionHasErrors('tahun');
        $this->actingAs($admin)->post('/spk/periods', ['bulan' => $aktif->bulan, 'tahun' => $aktif->tahun - 1])->assertSessionHas('error');
        $this->assertSame($aktif->id_periode, PeriodeUjian::aktif()->id_periode);

        // Guru dan murid tidak bisa membuka periode
        $this->actingAs($this->user('guru'))->post('/spk/periods', ['bulan' => 6, 'tahun' => 2099])->assertForbidden();
        $this->actingAs($this->user('murid'))->post('/spk/periods', ['bulan' => 6, 'tahun' => 2099])->assertForbidden();

        // Perbaikan nama periode tidak boleh mengubah urutan
        $baru = $this->bukaPeriodeBaru();
        $this->actingAs($admin)->put("/spk/periods/{$aktif->id_periode}", ['bulan' => $baru->bulan, 'tahun' => $baru->tahun + 1])->assertSessionHas('error');
        $this->actingAs($admin)->put("/spk/periods/{$aktif->id_periode}", ['bulan' => $aktif->bulan === 1 ? 2 : $aktif->bulan - 1, 'tahun' => $aktif->tahun])->assertSessionHas('success');
    }

    public function test_transkrip_dan_halaman_periode_lama(): void
    {
        $lama = PeriodeUjian::aktif();
        $baru = $this->bukaPeriodeBaru();
        $murid = $this->user('murid');

        $this->actingAs($murid)->get('/spk/my-grades')->assertOk()->assertSee($baru->nama());
        $this->actingAs($murid)->get("/spk/my-grades?periode={$lama->id_periode}")->assertOk()->assertSee('Transkrip '.$lama->nama());

        // Periode tanpa nilai murid ini tidak bisa dipilih
        $kosong = PeriodeUjian::create(['bulan' => 1, 'tahun' => 1999, 'status' => 'ditutup']);
        $this->actingAs($murid)->get("/spk/my-grades?periode={$kosong->id_periode}")->assertNotFound();

        foreach (['admin', 'pemilik', 'guru'] as $role) {
            foreach (['evaluations', 'calculate', 'report'] as $page) {
                $this->actingAs($this->user($role))->get("/spk/{$page}?periode={$lama->id_periode}")->assertOk()->assertSee($lama->nama());
            }
        }
        $this->actingAs($this->user('admin'))->get('/spk/periods')->assertOk()->assertSee($lama->nama())->assertSee($baru->nama());
        $this->actingAs($this->user('admin'))->get("/spk/evaluations?periode={$lama->id_periode}")->assertDontSee('/spk/evaluations/create');
        $this->actingAs($this->user('admin'))->get("/spk/achievements?periode={$lama->id_periode}")->assertOk();
    }

    public function test_kode_murid_otomatis_per_instrumen(): void
    {
        $admin = $this->user('admin');
        $inst = Instrumen::pluck('id_instrumen', 'nama_instrumen');
        $tambah = function (string $nama, string $instrumen, array $extra = []) use ($admin, $inst) {
            $this->actingAs($admin)->post('/spk/students', $extra + ['nama_murid' => $nama, 'id_instrumen' => $inst[$instrumen]])->assertSessionHasNoErrors();

            return Murid::where('nama_murid', $nama)->firstOrFail()->kode_murid;
        };

        $this->assertSame('P01', $tambah('Kristavena', 'Piano'));
        $this->assertSame('P02', $tambah('Murid Piano 2', 'Piano'));
        $this->assertSame('D07', $tambah('Murid Drum', 'Drum'), 'lanjut dari D06 yang sudah ada');
        $this->assertSame('K01', $tambah('Murid Keyboard', 'Keyboard'));
        $this->assertSame('B01', $tambah('Murid Bass', 'Bass'));
        $this->assertSame('BL01', $tambah('Murid Biola', 'Biola'));
        $this->assertSame('B02', $tambah('Murid Bass 2', 'Bass'), 'kode BL tidak dihitung sebagai B');

        // Kode yang dikirim manual diabaikan
        $this->assertSame('P03', $tambah('Murid Iseng', 'Piano', ['kode_murid' => 'X99']));

        // Nomor tidak dipakai ulang bila ada celah; selalu lanjut dari yang terbesar
        Murid::where('kode_murid', 'P02')->update(['kode_murid' => 'P10']);
        $this->assertSame('P11', $tambah('Murid Piano 4', 'Piano'));

        // Edit tanpa ganti instrumen: kode tetap. Ganti instrumen: kode ikut instrumen baru.
        $m = Murid::where('kode_murid', 'P01')->firstOrFail();
        $this->actingAs($admin)->put("/spk/students/{$m->id_murid}", ['nama_murid' => 'Kristavena Aviela', 'id_instrumen' => $inst['Piano'], 'status' => 'active', 'kode_murid' => 'Z01']);
        $this->assertSame('P01', $m->fresh()->kode_murid);
        $this->actingAs($admin)->put("/spk/students/{$m->id_murid}", ['nama_murid' => 'Kristavena Aviela', 'id_instrumen' => $inst['Gitar'], 'status' => 'active']);
        $this->assertSame('G01', $m->fresh()->kode_murid);

        $this->actingAs($admin)->get('/spk/students')->assertOk()->assertSee('Piano (P)', false);
    }

    public function test_admin_tidak_bisa_membuat_atau_mengubah_akun_pemilik(): void
    {
        $admin = $this->user('admin');
        $pemilik = $this->user('pemilik');
        $guru = $this->user('guru');
        $data = ['nama' => 'Pemilik Palsu', 'email' => 'palsu@calistamusic.co', 'role' => 'pemilik', 'status_aktif' => 1, 'password' => 'rahasia1'];

        // Admin: tidak bisa membuat pemilik, menaikkan akun lain jadi pemilik, atau mengubah akun pemilik
        $this->actingAs($admin)->post('/spk/users', $data)->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('pengguna', ['email' => 'palsu@calistamusic.co']);
        $this->actingAs($admin)->put("/spk/users/{$guru->id_pengguna}", ['nama' => $guru->nama, 'email' => $guru->email, 'role' => 'pemilik', 'status_aktif' => 1])->assertSessionHasErrors('role');
        $this->assertSame('guru', $guru->fresh()->namaPeran());
        $this->actingAs($admin)->put("/spk/users/{$pemilik->id_pengguna}", ['nama' => $pemilik->nama, 'email' => $pemilik->email, 'role' => 'pemilik', 'status_aktif' => 1, 'password' => 'dibajak1'])->assertForbidden();
        $this->post('/logout');
        $this->post('/login', ['email' => $pemilik->email, 'password' => 'dibajak1'])->assertSessionHas('error');
        $this->actingAs($admin)->get('/spk/users')->assertOk()->assertSee('Dikelola pemilik')->assertDontSee('<option value="pemilik">', false);

        // Admin tetap bisa mengelola akun lain
        $this->actingAs($admin)->post('/spk/users', ['role' => 'admin', 'email' => 'admin2@calistamusic.co'] + $data)->assertSessionHasNoErrors();

        // Pemilik bisa semua
        $this->actingAs($pemilik)->post('/spk/users', $data)->assertSessionHasNoErrors();
        $this->assertSame('pemilik', Pengguna::where('email', 'palsu@calistamusic.co')->firstOrFail()->namaPeran());
        $this->actingAs($pemilik)->put("/spk/users/{$admin->id_pengguna}", ['nama' => 'Admin Baru', 'email' => $admin->email, 'role' => 'admin', 'status_aktif' => 1])->assertSessionHasNoErrors();
        $this->assertSame('Admin Baru', $admin->fresh()->nama);
        $this->actingAs($pemilik)->get('/spk/users')->assertOk()->assertDontSee('Dikelola pemilik')->assertSee('<option value="pemilik">', false);
    }

    public function test_laporan_tanpa_keterangan_metode(): void
    {
        $this->actingAs($this->user('admin'))->get('/spk/report')->assertOk()->assertDontSee('Simple Additive Weighting');
    }

    public function test_nilai_c3_tersimpan_tampil_terkunci_dengan_tombol_edit(): void
    {
        $guru = $this->user('guru');
        $kevin = Murid::where('kode_murid', 'D01')->firstOrFail();
        $hirzi = Murid::where('kode_murid', 'D02')->firstOrFail();

        $this->actingAs($guru)->post('/spk/evaluations/c3', ['indikator' => [$kevin->id_murid => [1 => 90, 2 => 77, 3 => 70, 4 => 89, 5 => 80]]])
            ->assertRedirect('/spk/evaluations/c3')->assertSessionHas('success', 'Nilai C3 1 murid berhasil disimpan.');

        $html = $this->actingAs($guru)->get('/spk/evaluations/c3')->assertOk()->assertSee('Tersimpan')->assertSee('data-edit', false)->getContent();

        // Baris Kevin: nilai tersimpan tampil dan terkunci; baris Hirzi (belum ada rincian) tetap bisa diisi
        $this->assertMatchesRegularExpression('/name="indikator\['.$kevin->id_murid.'\]\[2\]"[^>]*value="77"[^>]*disabled/s', $html);
        $this->assertDoesNotMatchRegularExpression('/name="indikator\['.$hirzi->id_murid.'\]\[1\]"[^>]*disabled/s', $html);

        // Edit: mengirim nilai baru hanya untuk baris yang dibuka
        $this->actingAs($guru)->post('/spk/evaluations/c3', ['indikator' => [$kevin->id_murid => [1 => 95, 2 => 95, 3 => 95, 4 => 95, 5 => 95]]]);
        $c3 = Kriteria::where('kode_kriteria', 'C3')->value('id_kriteria');
        $this->assertSame(5, Penilaian::where('id_murid', $kevin->id_murid)->where('id_kriteria', $c3)->value('nilai'));

        // Tidak ada isian sama sekali: tidak ada yang berubah
        $this->actingAs($guru)->post('/spk/evaluations/c3', ['indikator' => []])->assertSessionHas('error');
        $this->assertSame(5, Penilaian::where('id_murid', $kevin->id_murid)->where('id_kriteria', $c3)->value('nilai'));
    }

    // ============================== BUKA KEMBALI PERIODE ==============================

    public function test_admin_mengajukan_buka_kembali_dan_pemilik_menyetujui(): void
    {
        $admin = $this->user('admin');
        $pemilik = $this->user('pemilik');
        $lama = PeriodeUjian::aktif();
        $baru = $this->bukaPeriodeBaru();
        $murid = Murid::where('kode_murid', 'D01')->firstOrFail();
        $k1 = Kriteria::orderBy('kode_kriteria')->firstOrFail();
        $bobotLama = $k1->bobot;

        // Bobot diubah di periode baru
        $this->actingAs($admin)->put("/spk/criteria/{$k1->id_kriteria}", ['nama_kriteria' => $k1->nama_kriteria, 'bobot' => 33, 'jenis' => $k1->jenis]);

        // Admin mengajukan: periode belum berubah
        $this->actingAs($admin)->post("/spk/periods/{$lama->id_periode}/reopen", ['alasan' => ''])->assertSessionHasErrors('alasan');
        $this->actingAs($admin)->post("/spk/periods/{$lama->id_periode}/reopen", ['alasan' => 'Nilai C2 belum selesai'])->assertSessionHas('success');
        $pengajuan = PengajuanBukaPeriode::firstOrFail();
        $this->assertSame('menunggu', $pengajuan->status);
        $this->assertSame($baru->id_periode, PeriodeUjian::aktif()->id_periode);

        // Hanya satu pengajuan menunggu; admin tidak bisa memutuskan sendiri
        $this->actingAs($admin)->post("/spk/periods/{$lama->id_periode}/reopen", ['alasan' => 'lagi'])->assertSessionHas('error');
        $this->actingAs($admin)->put("/spk/period-requests/{$pengajuan->id_pengajuan}", ['keputusan' => 'disetujui'])->assertForbidden();
        $this->actingAs($pemilik)->get('/spk/periods')->assertOk()->assertSee('Menunggu persetujuan pemilik')->assertSee('Nilai C2 belum selesai');

        // Pemilik menyetujui: periode lama aktif lagi, periode baru ditutup, bobot lama kembali
        $this->actingAs($pemilik)->put("/spk/period-requests/{$pengajuan->id_pengajuan}", ['keputusan' => 'disetujui'])->assertSessionHas('success');
        $this->assertSame($lama->id_periode, PeriodeUjian::aktif()->id_periode);
        $this->assertFalse($baru->fresh()->isAktif());
        $this->assertSame('disetujui', $pengajuan->fresh()->status);
        $this->assertSame($pemilik->id_pengguna, $pengajuan->fresh()->id_pemeriksa);
        $this->assertEquals($bobotLama, $k1->fresh()->bobot);

        // Nilai kini masuk ke periode lama yang dibuka kembali
        $manual = Kriteria::all()->reject->isOtomatis()->mapWithKeys(fn ($c) => [$c->id_kriteria => 1])->all();
        $this->actingAs($admin)->put("/spk/evaluations/{$murid->id_murid}", ['nilai' => $manual])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->nilaiPeriode($lama, $murid)[$k1->id_kriteria]);
        $this->assertArrayNotHasKey($k1->id_kriteria, $this->nilaiPeriode($baru, $murid));

        // Lanjut lagi: periode baru yang sudah ada dilanjutkan (bukan dibuat ulang), bobotnya kembali 33
        $this->actingAs($admin)->get('/spk/periods')->assertSee('Lanjutkan periode berikutnya')->assertSee($baru->nama());
        $this->actingAs($admin)->post('/spk/periods', [])->assertSessionHas('success');
        $this->assertSame($baru->id_periode, PeriodeUjian::aktif()->id_periode);
        $this->assertSame(2, PeriodeUjian::count());
        $this->assertEquals(33, $k1->fresh()->bobot);
        $this->assertSame(1, $this->nilaiPeriode($lama, $murid)[$k1->id_kriteria], 'nilai periode lama terkunci lagi');
    }

    public function test_pemilik_langsung_membuka_dan_bisa_menolak(): void
    {
        $admin = $this->user('admin');
        $pemilik = $this->user('pemilik');
        $lama = PeriodeUjian::aktif();
        $baru = $this->bukaPeriodeBaru();

        // Ditolak: catatan wajib, periode tidak berubah
        $this->actingAs($admin)->post("/spk/periods/{$lama->id_periode}/reopen", ['alasan' => 'Salah tutup']);
        $pengajuan = PengajuanBukaPeriode::latest('id_pengajuan')->firstOrFail();
        $this->actingAs($pemilik)->put("/spk/period-requests/{$pengajuan->id_pengajuan}", ['keputusan' => 'ditolak'])->assertSessionHasErrors('catatan');
        $this->actingAs($pemilik)->put("/spk/period-requests/{$pengajuan->id_pengajuan}", ['keputusan' => 'ditolak', 'catatan' => 'Tidak perlu'])->assertSessionHas('success');
        $this->assertSame('ditolak', $pengajuan->fresh()->status);
        $this->assertSame($baru->id_periode, PeriodeUjian::aktif()->id_periode);
        $this->actingAs($pemilik)->put("/spk/period-requests/{$pengajuan->id_pengajuan}", ['keputusan' => 'disetujui'])->assertSessionHas('error');

        // Admin bisa membatalkan pengajuannya sendiri
        $this->actingAs($admin)->post("/spk/periods/{$lama->id_periode}/reopen", ['alasan' => 'Coba lagi']);
        $kedua = PengajuanBukaPeriode::latest('id_pengajuan')->firstOrFail();
        $this->actingAs($admin)->put("/spk/period-requests/{$kedua->id_pengajuan}/cancel")->assertSessionHas('success');
        $this->assertSame('dibatalkan', $kedua->fresh()->status);

        // Pemilik yang mengajukan: langsung berlaku
        $this->actingAs($pemilik)->post("/spk/periods/{$lama->id_periode}/reopen", ['alasan' => 'Koreksi nilai'])->assertSessionHas('success');
        $this->assertSame($lama->id_periode, PeriodeUjian::aktif()->id_periode);
        $this->assertSame('disetujui', PengajuanBukaPeriode::latest('id_pengajuan')->value('status'));
    }

    public function test_aturan_pengajuan_buka_kembali(): void
    {
        $admin = $this->user('admin');
        $pertama = PeriodeUjian::aktif();
        $kedua = $this->bukaPeriodeBaru();
        $ketiga = $this->bukaPeriodeBaru();

        // Hanya periode tepat sebelum yang berjalan
        $this->actingAs($admin)->post("/spk/periods/{$pertama->id_periode}/reopen", ['alasan' => 'x'])->assertSessionHas('error');
        $this->actingAs($admin)->post("/spk/periods/{$ketiga->id_periode}/reopen", ['alasan' => 'x'])->assertSessionHas('error');
        $this->assertSame(0, PengajuanBukaPeriode::count());

        // Guru dan murid tidak bisa mengajukan
        $this->actingAs($this->user('guru'))->post("/spk/periods/{$kedua->id_periode}/reopen", ['alasan' => 'x'])->assertForbidden();
        $this->actingAs($this->user('murid'))->post("/spk/periods/{$kedua->id_periode}/reopen", ['alasan' => 'x'])->assertForbidden();

        // Pengajuan yang belum diputuskan tidak berlaku lagi setelah periode berganti
        $this->actingAs($admin)->post("/spk/periods/{$kedua->id_periode}/reopen", ['alasan' => 'x']);
        $pengajuan = PengajuanBukaPeriode::firstOrFail();
        $this->bukaPeriodeBaru();
        $this->assertSame('dibatalkan', $pengajuan->fresh()->status);
        $this->actingAs($this->user('pemilik'))->put("/spk/period-requests/{$pengajuan->id_pengajuan}", ['keputusan' => 'disetujui'])->assertSessionHas('error');
    }

    public function test_form_nilai_menampilkan_panduan_c1(): void
    {
        $this->actingAs($this->user('admin'))->get('/spk/evaluations/create')->assertOk()
            ->assertSee('Lihat panduan penilaian C1')
            ->assertSee('Belum bisa membaca not balok secara mandiri.')
            ->assertSee('Mampu membaca sight-reading notasi kompleks dengan tempo dan ritme sempurna tanpa jeda.');
    }

    public function test_nilai_indikator_c3_lebih_dari_100_ditolak(): void
    {
        $student = Murid::first();
        foreach ([101, 150, 0, 1000] as $salah) {
            $this->actingAs($this->user('guru'))->post('/spk/evaluations/c3', ['indikator' => [$student->id_murid => [1 => $salah, 2 => 90]]])
                ->assertSessionHasErrors();
        }
        $this->actingAs($this->user('guru'))->post('/spk/evaluations/c3', ['indikator' => [$student->id_murid => [1 => 100, 2 => 100]]])
            ->assertSessionHasNoErrors();
    }

    public function test_notifikasi_murid_berprestasi_saat_periode_ditutup(): void
    {
        $lama = PeriodeUjian::aktif();
        $juara = collect((new SpkCalculator)->calculate($lama))->map(fn ($g) => $g['rankings'][0]['id_murid'] ?? null)->filter()->values();
        $this->assertNotEmpty($juara);
        $this->assertSame(0, \App\Models\Notifikasi::count());

        $this->bukaPeriodeBaru();
        $this->assertEqualsCanonicalizing($juara->all(), \App\Models\Notifikasi::where('id_periode', $lama->id_periode)->pluck('id_murid')->all());

        // Akun murid juara melihat notifikasi, lalu ditandai dibaca
        $murid = Murid::findOrFail($juara->first());
        $akun = $murid->pengguna ?? Pengguna::create([
            'id_peran' => Peran::where('nama_peran', 'murid')->value('id_peran'), 'id_murid' => $murid->id_murid,
            'nama' => $murid->nama_murid, 'email' => 'juara@calistamusic.co', 'kata_sandi' => 'password',
        ]);
        $this->actingAs($akun)->get('/spk/my-grades')->assertOk()->assertSee('murid berprestasi');
        $this->actingAs($akun)->get('/spk/notifications')->assertOk()->assertSee('Selamat! Anda murid berprestasi')->assertSee($lama->nama());
        $this->assertSame(0, \App\Models\Notifikasi::where('id_murid', $murid->id_murid)->belumDibaca()->count());

        // Murid lain tidak melihat notifikasi juara
        $bukanJuara = Murid::whereNotIn('id_murid', $juara)->whereHas('pengguna')->first();
        if ($bukanJuara) {
            $this->actingAs($bukanJuara->pengguna)->get('/spk/notifications')->assertOk()->assertSee('Belum ada notifikasi');
        }

        // Periode dibuka kembali: notifikasi ditarik
        $this->actingAs($this->user('pemilik'))->post("/spk/periods/{$lama->id_periode}/reopen", ['alasan' => 'Salah tutup'])->assertSessionHas('success');
        $this->assertSame(0, \App\Models\Notifikasi::where('id_periode', $lama->id_periode)->count());
    }

    public function test_halaman_c3_punya_pencarian_murid(): void
    {
        $murid = Murid::first();
        $this->actingAs($this->user('guru'))->get('/spk/evaluations/c3')->assertOk()
            ->assertSee('Cari nama atau kode murid')
            ->assertSee('data-cari="'.mb_strtolower($murid->nama_murid.' '.$murid->kode_murid).'"', false)
            ->assertSee('Murid tidak ditemukan');
    }

    public function test_perankingan_per_instrumen(): void
    {
        $piano = Instrumen::where('nama_instrumen', 'Piano')->value('id_instrumen');
        foreach (['Ana', 'Budi'] as $n) {
            $m = Murid::create(['nama_murid' => $n, 'id_instrumen' => $piano]);
            foreach (Kriteria::all() as $k) {
                Penilaian::updateOrCreate(['id_periode' => PeriodeUjian::aktif()->id_periode, 'id_murid' => $m->id_murid, 'id_kriteria' => $k->id_kriteria], ['nilai' => 3]);
            }
        }
        $admin = $this->user('admin');

        // Bawaan: instrumen pertama saja (Drum), Piano tidak ikut tampil
        $this->actingAs($admin)->get('/spk/calculate')->assertOk()
            ->assertSee('<h2>Drum</h2>', false)->assertDontSee('<h2>Piano</h2>', false)->assertSee('Semua instrumen');
        $this->actingAs($admin)->get('/spk/calculate?instrumen=Piano')->assertOk()
            ->assertSee('<h2>Piano</h2>', false)->assertDontSee('<h2>Drum</h2>', false);
        $this->actingAs($admin)->get('/spk/calculate?instrumen=semua')->assertOk()
            ->assertSee('<h2>Piano</h2>', false)->assertSee('<h2>Drum</h2>', false);
        // Nama instrumen tidak dikenal: kembali ke instrumen pertama
        $this->actingAs($admin)->get('/spk/calculate?instrumen=xyz')->assertOk()->assertSee('<h2>Drum</h2>', false);
    }
}
