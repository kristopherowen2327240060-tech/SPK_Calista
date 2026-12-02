<?php

namespace App\Http\Controllers;

use App\Models\Murid;
use App\Models\PeriodeUjian;
use App\Models\Prestasi;
use App\Models\TingkatPrestasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Bukti prestasi eksternal (C5): diunggah murid, diperiksa admin.
 * Tidak ada aksi hapus; berkas dan hasil pemeriksaan lama tetap tersimpan sebagai riwayat.
 */
class AchievementController extends Controller
{
    private const RELASI = ['periode', 'murid.instrumen', 'tingkat', 'berkasTerakhir', 'verifikasiTerakhir.tingkat', 'verifikasiTerakhir.pengguna'];

    // ---------------------------------------------------------------- MURID

    public function mine(Request $request)
    {
        $student = $request->user()->murid;
        $periode = PeriodeUjian::aktif();
        $achievements = $student ? $student->prestasi()->with(self::RELASI)->latest('id_prestasi')->get() : collect();
        $score = $achievements->where('id_periode', $periode->id_periode)->max(fn ($p) => $p->poin()) ?? 1;
        $label = TingkatPrestasi::where('poin', $score)->value('nama_tingkat');

        return view('achievements.mine', compact('student', 'achievements', 'score', 'label', 'periode'));
    }

    public function create(Request $request)
    {
        $this->activeStudent($request);

        return view('achievements.form', ['achievement' => new Prestasi, 'levels' => TingkatPrestasi::pilihan()]);
    }

    public function store(Request $request)
    {
        $murid = $this->activeStudent($request);
        [$data, $jenis] = $this->validated($request, true);
        $berkas = $this->storeFile($request, $murid);

        DB::transaction(function () use ($murid, $data, $jenis, $berkas) {
            $murid->prestasi()->create($data)->berkas()->create($berkas + ['jenis_bukti' => $jenis, 'revisi' => 1]);
        });

        return redirect()->route('achievements.mine')
            ->with('success', 'Bukti berhasil dikirim dan sedang menunggu pemeriksaan admin.');
    }

    public function edit(Request $request, Prestasi $prestasi)
    {
        $this->ownEditable($request, $prestasi);

        return view('achievements.form', ['achievement' => $prestasi->load(self::RELASI), 'levels' => TingkatPrestasi::pilihan()]);
    }

    public function update(Request $request, Prestasi $prestasi)
    {
        $murid = $this->ownEditable($request, $prestasi);

        // Ganti jenis bukti berarti berkasnya juga harus diganti.
        [$data, $jenis] = $this->validated($request, $request->input('jenis_bukti') !== $prestasi->berkasTerakhir->jenis_bukti);
        $berkas = $request->hasFile('file') ? $this->storeFile($request, $murid) : null;

        $saved = DB::transaction(function () use ($prestasi, $data, $jenis, $berkas) {
            $fresh = Prestasi::lockForUpdate()->findOrFail($prestasi->id_prestasi);
            if ($fresh->status === 'disetujui') {
                return false;
            }

            // Setiap pengiriman ulang menjadi revisi baru, walaupun berkasnya tetap sama.
            $lama = $fresh->berkasTerakhir;
            $fresh->berkas()->create(($berkas ?? $lama->only('lokasi_berkas', 'nama_berkas', 'tipe_berkas')) + [
                'jenis_bukti' => $jenis,
                'revisi' => $lama->revisi + 1,
            ]);
            $fresh->update($data + ['status' => 'menunggu']);

            return true;
        });

        return redirect()->route('achievements.mine')->with(
            $saved ? 'success' : 'error',
            $saved ? 'Bukti diperbarui dan dikirim ulang ke admin.' : 'Bukti ini baru saja disetujui admin sehingga tidak dapat diubah.',
        );
    }

    // ---------------------------------------------------------------- ADMIN

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['disetujui', 'ditolak', 'all'], true)
            ? $request->query('status') : 'menunggu';

        $periode = PeriodeUjian::dariRequest($request);
        $daftarPeriode = PeriodeUjian::daftar();

        $achievements = Prestasi::with(self::RELASI)->where('id_periode', $periode->id_periode)
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('id_prestasi')->get();

        $counts = Prestasi::where('id_periode', $periode->id_periode)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('achievements.index', compact('achievements', 'status', 'counts', 'periode', 'daftarPeriode'));
    }

    public function show(Prestasi $prestasi)
    {
        return view('achievements.show', ['achievement' => $prestasi->load(self::RELASI), 'levels' => TingkatPrestasi::pilihan()]);
    }

    public function verify(Request $request, Prestasi $prestasi)
    {
        if ($prestasi->terkunci()) {
            return back()->with('error', 'Bukti ini milik periode yang sudah ditutup sehingga tidak dapat diperiksa lagi.');
        }

        $data = $request->validate([
            'keputusan' => 'required|in:disetujui,ditolak',
            'id_tingkat' => ['required_if:keputusan,disetujui', 'nullable', Rule::in(TingkatPrestasi::pilihan()->modelKeys())],
            'catatan' => 'required_if:keputusan,ditolak|nullable|string|max:500',
            'revisi' => 'required|integer',
        ]);

        $saved = DB::transaction(function () use ($prestasi, $data, $request) {
            $fresh = Prestasi::lockForUpdate()->findOrFail($prestasi->id_prestasi);

            // Murid bisa saja mengganti bukti saat admin sedang memeriksa versi lama.
            if ((int) $fresh->berkas()->max('revisi') !== (int) $data['revisi']) {
                return false;
            }

            $fresh->verifikasi()->create([
                'id_pengguna' => $request->user()->id_pengguna,
                'id_tingkat' => $data['keputusan'] === 'disetujui' ? $data['id_tingkat'] : null,
                'keputusan' => $data['keputusan'],
                'catatan' => $data['catatan'] ?? null,
                'waktu_verifikasi' => now(),
            ]);
            $fresh->update(['status' => $data['keputusan']]);

            return true;
        });

        if (! $saved) {
            return back()->with('error', 'Murid baru saja memperbarui bukti ini. Silakan periksa versi terbarunya.');
        }

        return redirect()->route('achievements.index')->with('success', $data['keputusan'] === 'disetujui'
            ? "Bukti disetujui. Nilai C5 {$prestasi->murid->nama_murid} sudah diperbarui."
            : 'Bukti ditolak dan catatan dikirim ke murid.');
    }

    // ---------------------------------------------------------------- BERKAS

    /** Berkas disimpan privat: hanya admin, pemilik, dan murid yang bersangkutan yang bisa membuka. */
    public function file(Request $request, Prestasi $prestasi)
    {
        $user = $request->user();
        $isOwner = $user->namaPeran() === 'murid' && $user->id_murid === $prestasi->id_murid;
        abort_unless($user->canManage() || $isOwner, 403);

        $disk = Storage::disk('local');
        $berkas = $prestasi->berkasTerakhir;
        abort_unless($berkas && $disk->exists($berkas->lokasi_berkas), 404, 'Berkas tidak ditemukan.');

        return response()->file($disk->path($berkas->lokasi_berkas), [
            'Content-Type' => $berkas->tipe_berkas,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // ---------------------------------------------------------------- BANTUAN

    private function activeStudent(Request $request): Murid
    {
        $murid = $request->user()->murid;
        abort_if(! $murid, 403, 'Akun Anda belum dihubungkan ke data murid. Silakan hubungi admin.');
        abort_unless($murid->isActive(), 403, 'Status Anda inactive, sehingga tidak dapat mengirim bukti.');

        return $murid;
    }

    private function ownEditable(Request $request, Prestasi $prestasi): Murid
    {
        $murid = $this->activeStudent($request);
        abort_unless($prestasi->id_murid === $murid->id_murid, 403);
        abort_if($prestasi->status === 'disetujui', 403, 'Bukti yang sudah disetujui tidak dapat diubah.');
        abort_if($prestasi->terkunci(), 403, 'Bukti dari periode ujian yang sudah ditutup tidak dapat diubah.');

        return $murid;
    }

    /** @return array{0: array, 1: string} data prestasi dan jenis bukti */
    private function validated(Request $request, bool $fileRequired): array
    {
        $jenis = $request->input('jenis_bukti');
        $extensions = is_string($jenis) ? (Prestasi::JENIS_BUKTI[$jenis] ?? 'pdf') : 'pdf';

        $data = $request->validate([
            'nama_acara' => 'required|string|max:255',
            'penyelenggara' => 'nullable|string|max:255',
            'tanggal_acara' => 'required|date|before_or_equal:today',
            'id_tingkat' => ['required', Rule::in(TingkatPrestasi::pilihan()->modelKeys())],
            'keterangan' => 'nullable|string|max:1000',
            'jenis_bukti' => ['required', Rule::in(array_keys(Prestasi::JENIS_BUKTI))],
            'file' => [
                $fileRequired ? 'required' : 'nullable', 'file',
                "mimes:{$extensions}", "extensions:{$extensions}", 'max:'.Prestasi::MAKS_MB * 1024,
            ],
        ]);
        unset($data['file'], $data['jenis_bukti']);

        return [$data, $jenis];
    }

    private function storeFile(Request $request, Murid $murid): array
    {
        $file = $request->file('file');

        return [
            'lokasi_berkas' => $file->store("achievements/{$murid->id_murid}", 'local'),
            'nama_berkas' => mb_substr($file->getClientOriginalName(), -200),
            'tipe_berkas' => $file->getMimeType(),
        ];
    }
}
