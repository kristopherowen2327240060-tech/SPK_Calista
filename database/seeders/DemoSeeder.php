<?php

namespace Database\Seeders;

use App\Models\IndikatorC3;
use App\Models\Instrumen;
use App\Models\Kriteria;
use App\Models\Murid;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\Peran;
use App\Models\PeriodeUjian;
use App\Models\Prestasi;
use App\Models\TingkatPrestasi;
use App\Services\SpkCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data demo untuk tangkapan layar / presentasi: setiap instrumen dilengkapi sampai 10 murid aktif,
 * lengkap dengan nilai C1-C5 di semua periode, rincian indikator C3, dan bukti prestasi C5 di periode aktif.
 * Murid yang sudah ada tidak diubah. Jalankan sekali: php artisan db:seed --class=DemoSeeder
 *
 * Akun murid juara periode terakhir yang ditutup dibuat dengan kata sandi "password" (hanya untuk demo lokal).
 */
class DemoSeeder extends Seeder
{
    private const PER_INSTRUMEN = 10;

    private const NAMA = [
        'Drum' => ['Rafael Pratama', 'Dimas Saputra', 'Yosua Hartono', 'Bima Aditya'],
        'Piano' => ['Angelina Wijaya', 'Clarissa Tan', 'Nadia Putri', 'Felicia Gunawan', 'Jessica Halim', 'Michelle Santoso', 'Aurelia Kusuma', 'Theresia Lim', 'Vanessa Liong', 'Gabriella Susanto'],
        'Keyboard' => ['Rizky Ramadhan', 'Kezia Natalia', 'Farhan Akbar', 'Nayla Azzahra', 'Steven Wirawan', 'Cindy Oktaviani', 'Galih Permana', 'Salsabila Rahma', 'Daniel Sutanto', 'Putri Anggraini'],
        'Gitar' => ['Aldo Firmansyah', 'Bryan Wiguna', 'Reza Mahendra', 'Kevin Christian', 'Fadli Hidayat', 'Andreas Setiawan', 'Yoga Prasetyo', 'Nicholas Hendra', 'Ilham Maulana', 'Jonathan Salim'],
        'Vokal' => ['Sekar Ayu', 'Tiara Maharani', 'Olivia Hartanto', 'Rachel Amanda', 'Dinda Lestari', 'Grace Valencia', 'Anisa Fitriani', 'Celine Agustina', 'Maria Fransiska', 'Zahra Aulia'],
        'Electone' => ['Kenneth Wijaya', 'Shania Puspita', 'Evan Kurniawan', 'Laras Wulandari', 'Hans Gunadi', 'Amelia Sari', 'Justin Tanoto', 'Keisha Ramadhani', 'Rio Saputra', 'Patricia Dewi'],
        'Bass' => ['Arya Wibowo', 'Samuel Pardede', 'Fikri Hakim', 'Eric Setiadi', 'Lukas Simanjuntak', 'Hendra Kusnadi', 'Rangga Pradipta', 'Timothy Lie', 'Bagas Nugroho', 'Vincent Tjahjadi'],
        'Biola' => ['Elisabeth Hutapea', 'Kirana Larasati', 'Stefanie Yolanda', 'Alya Safitri', 'Jovita Tanuwijaya', 'Cahaya Ningrum', 'Natasha Gozali', 'Bunga Citra', 'Priscilla Wenas', 'Hana Maharani'],
    ];

    private const ACARA = [
        ['Kompetisi Musik Nasional Pelajar', 'Kementerian Pendidikan', 5],
        ['Festival Musik Sumatera Selatan', 'Dinas Kebudayaan Sumsel', 4],
        ['Lomba Musik Antar Sekolah Palembang', 'Dinas Pendidikan Kota Palembang', 4],
        ['Palembang Youth Music Competition', 'Komunitas Musik Palembang', 3],
        ['Festival Seni Pelajar Sriwijaya', 'Universitas Sriwijaya', 3],
        ['Konser Amal Natal Gereja', 'Panitia Natal Bersama', 2],
        ['Pentas Seni HUT Kota Palembang', 'Pemerintah Kota Palembang', 2],
    ];

    public function run(): void
    {
        mt_srand(23);

        $kriteria = Kriteria::pluck('id_kriteria', 'kode_kriteria');
        $indikator = IndikatorC3::orderBy('urutan')->pluck('id_indikator')->all();
        $periode = PeriodeUjian::orderBy('tahun')->orderBy('bulan')->get();
        $aktif = PeriodeUjian::aktif();
        $admin = Pengguna::whereRelation('peran', 'nama_peran', 'admin')->firstOrFail();

        DB::transaction(function () use ($kriteria, $indikator, $periode, $aktif, $admin) {
            $baru = collect();

            foreach (Instrumen::orderBy('id_instrumen')->get() as $inst) {
                $kurang = self::PER_INSTRUMEN - Murid::active()->where('id_instrumen', $inst->id_instrumen)->count();
                foreach (array_slice(self::NAMA[$inst->nama_instrumen] ?? [], 0, max(0, $kurang)) as $nama) {
                    $baru->push(Murid::firstOrCreate(['nama_murid' => $nama, 'id_instrumen' => $inst->id_instrumen]));
                }
            }

            foreach ($baru as $murid) {
                $bakat = mt_rand(18, 40) / 10; // kemampuan dasar 1,8-4,0 agar peringkat bervariasi

                foreach ($periode as $p) {
                    $naik = ($p->urutan() - $periode->first()->urutan()) / 24; // sedikit membaik tiap periode
                    $skala = fn () => max(1, min(5, (int) round($bakat + $naik + mt_rand(-12, 12) / 10)));

                    foreach (['C1', 'C2', 'C4'] as $kode) {
                        $this->nilai($p, $murid, $kriteria[$kode], $skala());
                    }

                    // C3: rincian indikator 1-100, dikonversi seperti form guru
                    $isian = [];
                    foreach ($indikator as $id) {
                        $isian[$id] = max(50, min(100, (int) round(55 + ($bakat + $naik) * 8 + mt_rand(-8, 8))));
                    }
                    $rata = array_sum($isian) / count($isian);
                    $c3 = $this->nilai($p, $murid, $kriteria['C3'], match (true) {
                        $rata >= 90 => 5, $rata >= 80 => 4, $rata >= 70 => 3, $rata >= 60 => 2, default => 1,
                    });
                    foreach ($isian as $id => $v) {
                        $c3->nilaiIndikator()->updateOrCreate(['id_indikator' => $id], ['nilai' => $v]);
                    }

                    // C5 periode lama langsung diisi; periode aktif mengikuti bukti prestasi di bawah
                    if (! $p->isAktif()) {
                        $this->nilai($p, $murid, $kriteria['C5'], [1, 1, 1, 2, 2, 3, 3, 4, 5][mt_rand(0, 8)]);
                    }
                }
            }

            $this->buktiPrestasi($baru->shuffle()->take(24), $aktif, $admin);

            foreach ($periode->reject->isAktif() as $p) {
                Notifikasi::kirimUntukPeriode($p);
            }
        });

        $this->akunJuara($periode->reject->isAktif()->last());
    }

    private function nilai(PeriodeUjian $p, Murid $murid, int $idKriteria, int $nilai): Penilaian
    {
        return Penilaian::updateOrCreate(
            ['id_periode' => $p->id_periode, 'id_murid' => $murid->id_murid, 'id_kriteria' => $idKriteria],
            ['nilai' => $nilai],
        );
    }

    /** 15 disetujui, 3 ditolak, 6 menunggu pemeriksaan. */
    private function buktiPrestasi($daftar, PeriodeUjian $aktif, Pengguna $admin): void
    {
        $tingkat = TingkatPrestasi::pluck('id_tingkat', 'poin');

        foreach ($daftar->values() as $i => $murid) {
            [$acara, $penyelenggara, $poin] = self::ACARA[mt_rand(0, count(self::ACARA) - 1)];
            $status = $i < 15 ? 'disetujui' : ($i < 18 ? 'ditolak' : 'menunggu');
            $tanggal = now()->subDays(mt_rand(10, 150))->toDateString();

            $prestasi = $murid->prestasi()->create([
                'id_periode' => $aktif->id_periode, 'id_tingkat' => $tingkat[$poin],
                'nama_acara' => $acara, 'penyelenggara' => $penyelenggara, 'tanggal_acara' => $tanggal,
                'keterangan' => "Mengikuti {$acara} kategori {$murid->instrumen->nama_instrumen}.",
            ]);

            $lokasi = "achievements/{$murid->id_murid}/sertifikat-demo-{$prestasi->id_prestasi}.pdf";
            Storage::disk('local')->put($lokasi, $this->pdfSertifikat($murid->nama_murid, $acara, $penyelenggara, $tanggal));
            $prestasi->berkas()->create([
                'jenis_bukti' => 'sertifikat', 'lokasi_berkas' => $lokasi, 'revisi' => 1,
                'nama_berkas' => 'Sertifikat '.$murid->nama_murid.'.pdf', 'tipe_berkas' => 'application/pdf',
            ]);

            if ($status !== 'menunggu') {
                $prestasi->verifikasi()->create([
                    'id_pengguna' => $admin->id_pengguna,
                    'id_tingkat' => $status === 'disetujui' ? $tingkat[$poin] : null,
                    'keputusan' => $status,
                    'catatan' => $status === 'ditolak' ? 'Nama pada sertifikat tidak terbaca jelas. Mohon unggah ulang berkas yang lebih jelas.' : null,
                    'waktu_verifikasi' => now()->subDays(mt_rand(1, 9)),
                ]);
                $prestasi->update(['status' => $status]); // memicu sinkron nilai C5
            }
        }
    }

    /** Akun untuk juara tiap instrumen pada periode terakhir yang ditutup (yang belum punya akun). */
    private function akunJuara(?PeriodeUjian $periode): void
    {
        if (! $periode) {
            return;
        }

        $idPeran = Peran::where('nama_peran', 'murid')->value('id_peran');
        foreach (app(SpkCalculator::class)->calculate($periode) as $hasil) {
            $murid = Murid::find($hasil['rankings'][0]['id_murid'] ?? null);
            if (! $murid || $murid->pengguna()->exists()) {
                continue;
            }

            $email = strtolower(strtok($murid->nama_murid, ' ')).'.'.strtolower($murid->kode_murid).'@'.Pengguna::DOMAIN_EMAIL;
            Pengguna::firstOrCreate(['email' => $email], [
                'id_peran' => $idPeran, 'id_murid' => $murid->id_murid, 'nama' => $murid->nama_murid,
                'kata_sandi' => 'password', 'waktu_ganti_sandi' => now(),
            ]);
            $this->command?->info("Akun juara: {$email} ({$murid->instrumen->nama_instrumen})");
        }
    }

    /** PDF sertifikat sederhana (tanpa ekstensi GD). */
    private function pdfSertifikat(string $nama, string $acara, string $penyelenggara, string $tanggal): string
    {
        $esc = fn ($s) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
        $tengah = fn ($s, $size, $y, $font = 'F1') => sprintf("BT /%s %d Tf %.1f %d Td (%s) Tj ET\n", $font, $size, 421 - strlen($s) * $size * 0.26, $y, $esc($s));
        $isi = "0.12 0.42 0.40 RG 6 w 30 30 782 535 re S 1 w 42 42 758 511 re S\n"
            .$tengah('SERTIFIKAT', 40, 470, 'F2')
            .$tengah('Diberikan kepada', 16, 410)
            .$tengah($nama, 30, 360, 'F2')
            .$tengah('atas partisipasinya dalam', 16, 310)
            .$tengah($acara, 20, 275, 'F2')
            .$tengah('Diselenggarakan oleh '.$penyelenggara, 14, 230)
            .$tengah('Palembang, '.\Illuminate\Support\Carbon::parse($tanggal)->locale('id')->translatedFormat('d F Y'), 14, 140);

        $obj = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>',
            "<< /Length ".strlen($isi)." >>\nstream\n{$isi}endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offset = [];
        foreach ($obj as $i => $o) {
            $offset[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($obj) + 1)."\n0000000000 65535 f \n";
        foreach ($offset as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }

        return $pdf.'trailer << /Size '.(count($obj) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
