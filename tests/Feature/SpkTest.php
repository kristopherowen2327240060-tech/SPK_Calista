<?php

namespace Tests\Feature;

use App\Models\Kriteria;
use App\Models\Murid;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\Peran;
use App\Models\Prestasi;
use App\Models\TingkatPrestasi;
use App\Services\SpkCalculator;
use Database\Seeders\DatabaseSeeder;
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
        $this->seed(DatabaseSeeder::class);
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
        $data = ['nama' => 'Guru Baru', 'email' => 'g@x.com', 'role' => 'guru', 'status_aktif' => 1];
        $this->actingAs($this->user('admin'))
            ->post('/spk/users', $data + ['password' => 'awal123', 'waktu_ganti_sandi' => '2026-01-01'])->assertSessionHasNoErrors();

        $guru = Pengguna::where('email', 'g@x.com')->first();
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
}
