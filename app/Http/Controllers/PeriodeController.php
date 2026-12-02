<?php

namespace App\Http\Controllers;

use App\Models\PengajuanBukaPeriode;
use App\Models\PeriodeUjian;
use App\Models\Prestasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Periode ujian. Membuka periode baru otomatis menutup periode yang berjalan:
 * nilai, bukti prestasi, dan bobot kriteria periode itu dibekukan dan menjadi transkrip.
 *
 * Membuka kembali periode yang sudah ditutup (misalnya karena salah tutup) harus disetujui pemilik:
 * admin mengajukan, pemilik menyetujui atau menolak. Pemilik yang mengajukan sendiri langsung berlaku.
 */
class PeriodeController extends Controller
{
    public function index(Request $request)
    {
        $aktif = PeriodeUjian::aktif();
        $berikutnya = $aktif->berikutnya();
        $saran = $aktif->bulan <= 6 ? [12, $aktif->tahun] : [6, $aktif->tahun + 1];

        return view('spk.periods', [
            'periods' => PeriodeUjian::terbaru()->withCount([
                'penilaian as jumlah_murid' => fn ($q) => $q->select(DB::raw('count(distinct id_murid)')),
                'prestasi',
            ])->get(),
            'aktif' => $aktif,
            'berikutnya' => $berikutnya,
            'sebelumnya' => $aktif->sebelumnya(),
            'saranBulan' => $saran[0],
            'saranTahun' => $saran[1],
            'menunggu' => Prestasi::where('id_periode', $aktif->id_periode)->where('status', 'menunggu')->count(),
            'pengajuanMenunggu' => PengajuanBukaPeriode::with('periode', 'pengaju')->where('status', 'menunggu')->first(),
            'riwayatPengajuan' => PengajuanBukaPeriode::with('periode', 'pengaju', 'pemeriksa')->latest('id_pengajuan')->limit(10)->get(),
            'isPemilik' => $request->user()->namaPeran() === 'pemilik',
        ]);
    }

    /**
     * Menutup periode yang berjalan dan pindah ke periode berikutnya.
     * Bila periode berikutnya sudah pernah dibuat (karena periode sebelumnya dibuka kembali), periode itu yang dilanjutkan.
     */
    public function store(Request $request)
    {
        $aktif = PeriodeUjian::aktif();
        $berikutnya = $aktif->berikutnya();

        if ($berikutnya) {
            DB::transaction(fn () => $berikutnya->jadikanAktif());
            $this->batalkanPengajuanUsang();

            return redirect()->route('periods.index')->with('success', "{$berikutnya->nama()} dilanjutkan kembali. Nilai {$aktif->nama()} sudah dikunci.");
        }

        $data = $this->validated($request);
        if ($data['tahun'] * 12 + $data['bulan'] <= $aktif->urutan()) {
            return back()->withInput()->with('error', 'Periode baru harus setelah '.$aktif->nama().'.');
        }

        $baru = DB::transaction(function () use ($data) {
            $baru = PeriodeUjian::create($data + ['status' => 'ditutup']);
            $baru->jadikanAktif();

            return $baru;
        });
        $this->batalkanPengajuanUsang();

        return redirect()->route('periods.index')->with('success', "{$baru->nama()} dibuka. Nilai periode sebelumnya sudah dikunci dan tetap bisa dilihat.");
    }

    /** Hanya memperbaiki bulan/tahun (misalnya salah ketik). Nilai di dalamnya tidak berubah. */
    public function update(Request $request, PeriodeUjian $periode)
    {
        $data = $this->validated($request, $periode);
        $urutan = $data['tahun'] * 12 + $data['bulan'];

        $lain = PeriodeUjian::whereKeyNot($periode->id_periode)->get();
        $sebelum = $lain->filter(fn ($p) => $p->urutan() < $periode->urutan());
        $sesudah = $lain->filter(fn ($p) => $p->urutan() > $periode->urutan());
        if ($sebelum->contains(fn ($p) => $p->urutan() >= $urutan) || $sesudah->contains(fn ($p) => $p->urutan() <= $urutan)) {
            return back()->with('error', 'Urutan periode tidak boleh berubah. Pilih bulan di antara periode sebelum dan sesudahnya.');
        }

        $periode->update($data);

        return back()->with('success', "Periode berhasil diubah menjadi {$periode->nama()}.");
    }

    // ============================== BUKA KEMBALI PERIODE ==============================

    /** Admin mengajukan; pemilik yang mengajukan langsung disetujui. */
    public function ajukanBuka(Request $request, PeriodeUjian $periode)
    {
        $data = $request->validate(['alasan' => 'required|string|max:500'], [], ['alasan' => 'alasan']);
        $aktif = PeriodeUjian::aktif();

        if ($periode->id_periode !== $aktif->sebelumnya()?->id_periode) {
            return back()->with('error', 'Hanya periode tepat sebelum '.$aktif->nama().' yang bisa dibuka kembali.');
        }
        if (PengajuanBukaPeriode::where('status', 'menunggu')->exists()) {
            return back()->with('error', 'Masih ada pengajuan yang menunggu keputusan pemilik.');
        }

        $user = $request->user();
        $pengajuan = PengajuanBukaPeriode::create([
            'id_periode' => $periode->id_periode,
            'id_pengaju' => $user->id_pengguna,
            'alasan' => $data['alasan'],
        ]);

        if ($user->namaPeran() === 'pemilik') {
            return $this->setujui($pengajuan, $user->id_pengguna, null);
        }

        return back()->with('success', "Pengajuan membuka kembali {$periode->nama()} sudah dikirim. Periode akan dibuka setelah disetujui pemilik.");
    }

    /** Hanya pemilik. */
    public function putuskan(Request $request, PengajuanBukaPeriode $pengajuan)
    {
        $data = $request->validate([
            'keputusan' => 'required|in:disetujui,ditolak',
            'catatan' => 'required_if:keputusan,ditolak|nullable|string|max:500',
        ], ['catatan.required_if' => 'Catatan wajib diisi bila pengajuan ditolak.']);

        if ($pengajuan->status !== 'menunggu') {
            return back()->with('error', 'Pengajuan ini sudah diputuskan.');
        }

        if ($data['keputusan'] === 'ditolak') {
            $pengajuan->update([
                'status' => 'ditolak', 'id_pemeriksa' => $request->user()->id_pengguna,
                'catatan' => $data['catatan'], 'waktu_diputuskan' => now(),
            ]);

            return back()->with('success', 'Pengajuan ditolak. Periode yang berjalan tidak berubah.');
        }

        return $this->setujui($pengajuan, $request->user()->id_pengguna, $data['catatan'] ?? null);
    }

    /** Admin pengaju boleh membatalkan pengajuannya sendiri selama belum diputuskan. */
    public function batalkan(Request $request, PengajuanBukaPeriode $pengajuan)
    {
        abort_unless($pengajuan->id_pengaju === $request->user()->id_pengguna, 403);
        if ($pengajuan->status !== 'menunggu') {
            return back()->with('error', 'Pengajuan ini sudah diputuskan.');
        }

        $pengajuan->update(['status' => 'dibatalkan', 'waktu_diputuskan' => now()]);

        return back()->with('success', 'Pengajuan dibatalkan.');
    }

    private function setujui(PengajuanBukaPeriode $pengajuan, int $idPemeriksa, ?string $catatan)
    {
        $aktif = PeriodeUjian::aktif();
        $periode = $pengajuan->periode;

        // Keadaan bisa sudah berubah sejak pengajuan dibuat (misalnya periode baru sudah dibuka lagi)
        if ($periode->id_periode !== $aktif->sebelumnya()?->id_periode) {
            $pengajuan->update(['status' => 'dibatalkan', 'catatan' => 'Periode berjalan sudah berubah sejak pengajuan dibuat.', 'waktu_diputuskan' => now()]);

            return back()->with('error', 'Pengajuan tidak berlaku lagi karena periode yang berjalan sudah berubah.');
        }

        DB::transaction(function () use ($pengajuan, $periode, $idPemeriksa, $catatan) {
            $periode->jadikanAktif();
            $pengajuan->update([
                'status' => 'disetujui', 'id_pemeriksa' => $idPemeriksa,
                'catatan' => $catatan, 'waktu_diputuskan' => now(),
            ]);
        });

        return redirect()->route('periods.index')->with('success', "{$periode->nama()} dibuka kembali. {$aktif->nama()} ditutup sementara dan bisa dilanjutkan lagi nanti.");
    }

    /** Pengajuan yang menunggu tidak berlaku lagi setelah periode berjalan berganti. */
    private function batalkanPengajuanUsang(): void
    {
        PengajuanBukaPeriode::where('status', 'menunggu')->update([
            'status' => 'dibatalkan', 'catatan' => 'Periode berjalan sudah berganti sebelum pengajuan diputuskan.', 'waktu_diputuskan' => now(),
        ]);
    }

    private function validated(Request $request, ?PeriodeUjian $periode = null): array
    {
        $data = $request->validate([
            'bulan' => 'required|integer|between:1,12',
            'tahun' => ['required', 'integer', 'between:2000,2100', Rule::unique('periode_ujian', 'tahun')
                ->where('bulan', $request->integer('bulan'))->ignore($periode?->id_periode, 'id_periode')],
        ], ['tahun.unique' => 'Periode dengan bulan dan tahun tersebut sudah ada.']);

        return ['bulan' => (int) $data['bulan'], 'tahun' => (int) $data['tahun']];
    }
}
