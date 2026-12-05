<?php

namespace App\Http\Controllers;

use App\Models\IndikatorC3;
use App\Models\Instrumen;
use App\Models\Kriteria;
use App\Models\Murid;
use App\Models\Pengguna;
use App\Models\Penilaian;
use App\Models\Peran;
use App\Models\PeriodeUjian;
use App\Models\Prestasi;
use App\Models\TingkatPrestasi;
use App\Services\SpkCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Catatan: data yang sudah diinput tidak memiliki aksi hapus, hanya tambah dan edit.
 * Murid yang berhenti les diubah statusnya menjadi inactive.
 */
class SpkController extends Controller
{
    public function dashboard(SpkCalculator $calculator)
    {
        $periode = PeriodeUjian::aktif();
        $results = $calculator->calculate($periode);

        return view('spk.dashboard', [
            'periode' => $periode,
            'totalActive' => Murid::active()->count(),
            'totalInactive' => Murid::where('status', 'inactive')->count(),
            'totalComplete' => collect($results)->sum(fn ($g) => count($g['rankings'])),
            'totalPending' => Prestasi::where('id_periode', $periode->id_periode)->where('status', 'menunggu')->count(),
            'instrumentStats' => Instrumen::withCount(['murid as total' => fn ($q) => $q->active()])
                ->get()->where('total', '>', 0)->sortByDesc('total'),
            'winners' => collect($results)->map(fn ($g) => $g['rankings'][0] ?? null)->filter(),
            'pending' => Prestasi::with('murid', 'tingkat')->where('id_periode', $periode->id_periode)->where('status', 'menunggu')->oldest('dibuat_pada')->limit(5)->get(),
        ]);
    }

    // ============================== KRITERIA ==============================

    public function indexCriteria()
    {
        $criteria = Kriteria::orderBy('kode_kriteria')->get();
        $totalWeight = (float) $criteria->sum('bobot');
        $tingkat = TingkatPrestasi::orderByDesc('poin')->get();

        return view('spk.criteria', compact('criteria', 'totalWeight', 'tingkat'));
    }

    public function updateCriterion(Request $request, $id)
    {
        $data = $request->validate([
            'nama_kriteria' => 'required|string|max:255',
            'bobot' => 'required|numeric|gt:0|max:100',
            'jenis' => 'required|in:benefit,cost',
        ]);

        Kriteria::findOrFail($id)->update($data);

        return back()->with('success', 'Kriteria berhasil diperbarui.');
    }

    // ============================== MURID ==============================

    public function indexStudents(Request $request)
    {
        $instrument = $request->query('instrumen');
        $status = in_array($request->query('status'), ['inactive', 'all'], true) ? $request->query('status') : 'active';

        $students = Murid::with('pengguna', 'instrumen')
            ->when($instrument, fn ($q) => $q->where('id_instrumen', $instrument))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderBy('kode_murid')->get();

        $counts = Murid::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $instruments = Instrumen::orderBy('id_instrumen')->get();

        // Pratinjau kode otomatis di form: id_instrumen => kode berikutnya
        $kodeBerikutnya = $instruments->mapWithKeys(fn ($i) => [$i->id_instrumen => Murid::kodeBerikutnya($i->id_instrumen)]);

        return view('spk.students', compact('students', 'instrument', 'instruments', 'status', 'counts', 'kodeBerikutnya'));
    }

    public function storeStudent(Request $request)
    {
        $murid = Murid::create($this->validateStudent($request));

        return redirect()->route('students.index')->with('success', "Murid baru {$murid->nama_murid} ditambahkan dengan kode {$murid->kode_murid}.");
    }

    public function updateStudent(Request $request, $id)
    {
        $murid = Murid::findOrFail($id);
        $kodeLama = $murid->kode_murid;
        $murid->update($this->validateStudent($request, $murid));

        return back()->with('success', $murid->kode_murid === $kodeLama
            ? "Data {$murid->nama_murid} berhasil diperbarui."
            : "Data {$murid->nama_murid} berhasil diperbarui. Instrumen berganti, kode murid menjadi {$murid->kode_murid}.");
    }

    /** Kode murid tidak diisi manual; dibuat otomatis dari instrumen (lihat Murid::kodeBerikutnya). */
    private function validateStudent(Request $request, ?Murid $murid = null): array
    {
        return $request->validate([
            'nama_murid' => 'required|string|max:255',
            'id_instrumen' => 'required|exists:instrumen,id_instrumen',
            'status' => [$murid ? 'required' : 'sometimes', 'in:active,inactive'],
        ]);
    }

    // ============================== NILAI ==============================

    /** Nilai per periode. Periode yang sudah ditutup hanya bisa dilihat. */
    public function indexEvaluations(Request $request)
    {
        $periode = PeriodeUjian::dariRequest($request);
        $criteria = $periode->kriteria();
        $instrument = $request->query('instrumen');
        $status = $request->query('status') === 'inactive' ? 'inactive' : 'active';

        $students = Murid::with(['instrumen', 'penilaian' => fn ($q) => $q->where('id_periode', $periode->id_periode)])
            ->where('status', $status)
            ->when($instrument, fn ($q) => $q->where('id_instrumen', $instrument))
            ->when(! $periode->isAktif(), fn ($q) => $q->whereHas('penilaian', fn ($p) => $p->where('id_periode', $periode->id_periode)))
            ->orderBy('kode_murid')->get();

        $instruments = Instrumen::orderBy('id_instrumen')->get();
        $daftarPeriode = PeriodeUjian::daftar();

        return view('spk.evaluations', compact('criteria', 'students', 'instrument', 'instruments', 'status', 'periode', 'daftarPeriode'));
    }

    /** Input dan edit nilai selalu untuk periode aktif, sehingga nilai periode lama tidak pernah berubah. */
    public function createEvaluation()
    {
        $periode = PeriodeUjian::aktif();

        return view('spk.evaluation_form', [
            'periode' => $periode,
            'student' => null,
            'students' => Murid::active()->with(['instrumen', 'penilaian' => fn ($q) => $q->where('id_periode', $periode->id_periode)])->orderBy('kode_murid')->get(),
            'criteria' => Kriteria::orderBy('kode_kriteria')->get(),
            'scores' => [],
        ]);
    }

    public function editEvaluation($idMurid)
    {
        $periode = PeriodeUjian::aktif();
        $murid = Murid::with('instrumen')->findOrFail($idMurid);

        return view('spk.evaluation_form', [
            'periode' => $periode,
            'student' => $murid,
            'students' => collect(),
            'criteria' => Kriteria::orderBy('kode_kriteria')->get(),
            'scores' => $murid->penilaianPeriode($periode)->pluck('nilai', 'id_kriteria')->all(),
        ]);
    }

    public function storeEvaluation(Request $request)
    {
        $request->validate(['id_murid' => ['required', Rule::exists('murid', 'id_murid')->where('status', 'active')]]);
        $this->saveScores($request, (int) $request->id_murid);

        return redirect()->route('evaluations.index')->with('success', 'Nilai evaluasi berhasil disimpan.');
    }

    public function updateEvaluation(Request $request, $idMurid)
    {
        $murid = Murid::findOrFail($idMurid);
        $this->saveScores($request, $murid->id_murid);

        return redirect()->route('evaluations.index')->with('success', "Nilai {$murid->nama_murid} berhasil diperbarui.");
    }

    /** Hanya kriteria manual; C3 dan C5 diabaikan meskipun dikirim lewat form. */
    private function saveScores(Request $request, int $idMurid): void
    {
        $periode = PeriodeUjian::aktif();
        $manual = Kriteria::all()->reject->isOtomatis();

        $request->validate(
            $manual->mapWithKeys(fn ($c) => ["nilai.{$c->id_kriteria}" => 'required|integer|between:1,5'])->all(),
            [],
            $manual->mapWithKeys(fn ($c) => ["nilai.{$c->id_kriteria}" => "nilai {$c->kode_kriteria}"])->all(),
        );

        foreach ($manual as $kriteria) {
            Penilaian::updateOrCreate(
                ['id_periode' => $periode->id_periode, 'id_murid' => $idMurid, 'id_kriteria' => $kriteria->id_kriteria],
                ['nilai' => $request->input("nilai.{$kriteria->id_kriteria}")],
            );
        }
    }

    // ============================== NILAI C3 (GURU) ==============================

    public function createC3Evaluation()
    {
        $kriteria = Kriteria::where('kode_kriteria', 'C3')->firstOrFail();
        $periode = PeriodeUjian::aktif();

        return view('spk.create_c3_evaluation', [
            'periode' => $periode,
            'criterionC3' => $kriteria,
            'indicators' => IndikatorC3::orderBy('urutan')->get(),
            'students' => Murid::active()->with('instrumen')->orderBy('kode_murid')->get(),
            'evaluations' => Penilaian::with('nilaiIndikator')->where('id_periode', $periode->id_periode)
                ->where('id_kriteria', $kriteria->id_kriteria)->get()->keyBy('id_murid'),
        ]);
    }

    public function storeC3Evaluation(Request $request)
    {
        $request->validate([
            'indikator' => 'nullable|array',
            'indikator.*' => 'array',
            'indikator.*.*' => 'nullable|integer|between:1,100',
        ], [], ['indikator.*.*' => 'nilai indikator']);

        $kriteria = Kriteria::where('kode_kriteria', 'C3')->firstOrFail();
        $idIndikator = IndikatorC3::pluck('id_indikator')->all();
        $periode = PeriodeUjian::aktif();

        $tersimpan = DB::transaction(function () use ($request, $kriteria, $idIndikator, $periode) {
            $tersimpan = 0;
            foreach (Murid::active()->get() as $murid) {
                $isian = array_filter(
                    $request->input("indikator.{$murid->id_murid}", []),
                    fn ($nilai, $id) => filled($nilai) && in_array((int) $id, $idIndikator, true),
                    ARRAY_FILTER_USE_BOTH,
                );

                if (! $isian) {
                    continue;
                }

                $rata = array_sum($isian) / count($isian);

                $penilaian = Penilaian::updateOrCreate(
                    ['id_periode' => $periode->id_periode, 'id_murid' => $murid->id_murid, 'id_kriteria' => $kriteria->id_kriteria],
                    ['nilai' => match (true) {
                        $rata >= 90 => 5,
                        $rata >= 80 => 4,
                        $rata >= 70 => 3,
                        $rata >= 60 => 2,
                        default => 1,
                    }],
                );

                // Rincian indikator mengikuti isian terakhir
                $penilaian->nilaiIndikator()->whereNotIn('id_indikator', array_keys($isian))->delete();
                foreach ($isian as $id => $nilai) {
                    $penilaian->nilaiIndikator()->updateOrCreate(['id_indikator' => $id], ['nilai' => $nilai]);
                }
                $tersimpan++;
            }

            return $tersimpan;
        });

        // Kembali ke halaman C3 agar guru langsung melihat nilai yang baru disimpan
        return redirect()->route('evaluations.c3.create')->with(
            $tersimpan ? 'success' : 'error',
            $tersimpan ? "Nilai C3 {$tersimpan} murid berhasil disimpan." : 'Tidak ada nilai yang disimpan. Isi minimal satu indikator.',
        );
    }

    // ============================== MURID: TRANSKRIP ==============================

    /**
     * Transkrip per periode ujian. Selalu diambil dari akun yang masuk, sehingga murid hanya melihat nilainya sendiri.
     * Pilihan periode: periode aktif dan setiap periode lama yang memiliki nilai murid ini.
     */
    public function myGrades(Request $request)
    {
        $student = Auth::user()->murid;
        $aktif = PeriodeUjian::aktif();
        $daftarPeriode = PeriodeUjian::terbaru()
            ->where(fn ($q) => $q->whereKey($aktif->id_periode)
                ->orWhereHas('penilaian', fn ($p) => $p->where('id_murid', $student?->id_murid)))
            ->get();

        $periode = $daftarPeriode->firstWhere('id_periode', (int) $request->query('periode', $aktif->id_periode));
        abort_unless($periode, 404);

        $criteria = $periode->kriteria();
        $scores = $student ? $student->penilaianPeriode($periode)->pluck('nilai', 'id_kriteria') : collect();
        $totalWeight = (float) $criteria->sum('bobot');
        $tingkat = TingkatPrestasi::pluck('nama_tingkat', 'poin');

        return view('spk.my_grades', compact('student', 'criteria', 'scores', 'totalWeight', 'tingkat', 'periode', 'daftarPeriode'));
    }

    /** Notifikasi murid sendiri. Membuka halaman ini menandai semua notifikasi sudah dibaca. */
    public function notifications()
    {
        $student = Auth::user()->murid;
        $items = $student ? $student->notifikasi()->with('periode')->latest('dibuat_pada')->latest('id_notifikasi')->get() : collect();
        $student?->notifikasi()->belumDibaca()->update(['dibaca_pada' => now()]);

        return view('spk.notifications', compact('student', 'items'));
    }

    // ============================== HASIL & LAPORAN ==============================

    public function calculateSpk(Request $request, SpkCalculator $calculator)
    {
        $periode = PeriodeUjian::dariRequest($request);
        $semua = $calculator->calculate($periode);

        // Ditampilkan per instrumen (bawaan: instrumen pertama); ?instrumen=semua menampilkan seluruhnya
        $pilihan = (string) $request->query('instrumen', '');
        if ($pilihan !== 'semua' && ! array_key_exists($pilihan, $semua)) {
            $pilihan = (string) array_key_first($semua);
        }

        return view('spk.ranking', [
            'results' => $pilihan === 'semua' ? $semua : array_intersect_key($semua, [$pilihan => true]),
            'daftarInstrumen' => array_map(fn ($g) => count($g['rankings']), $semua),
            'instrumen' => $pilihan,
            'periode' => $periode,
            'daftarPeriode' => PeriodeUjian::daftar(),
        ]);
    }

    /** Laporan resmi: 3 besar per instrumen. */
    public function report(Request $request, SpkCalculator $calculator)
    {
        $periode = PeriodeUjian::dariRequest($request);
        $results = collect($calculator->calculate($periode))
            ->map(fn ($group) => array_slice($group['rankings'], 0, 3))
            ->filter()->all();

        return view('spk.report', [
            'results' => $results,
            'criteria' => $periode->kriteria(),
            'periode' => $periode,
            'daftarPeriode' => PeriodeUjian::daftar(),
        ]);
    }

    // ============================== AKUN PENGGUNA ==============================

    public function indexUsers()
    {
        return view('spk.users', [
            'users' => Pengguna::with('murid')->orderByDesc('status_aktif')->orderBy('id_peran')->orderBy('nama')->get(),
            'students' => Murid::with('instrumen')->orderBy('kode_murid')->get(),
        ]);
    }

    public function storeUser(Request $request)
    {
        Pengguna::create($this->validateUser($request));

        return back()->with('success', 'Akun pengguna berhasil ditambahkan.');
    }

    public function updateUser(Request $request, $id)
    {
        $user = Pengguna::findOrFail($id);
        abort_unless($request->user()->bolehKelolaAkun($user), 403, 'Akun pemilik hanya dapat diubah oleh pemilik.');
        $data = $this->validateUser($request, $user);
        $self = $user->id_pengguna === Auth::id();

        // Mencegah admin mengunci dirinya sendiri di luar sistem
        if ($self && ($data['id_peran'] !== $user->id_peran || ! $data['status_aktif'])) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan atau mengubah role akun Anda sendiri.');
        }

        $passwordReset = isset($data['kata_sandi']);
        if ($passwordReset) {
            // Kata sandi dari admin dianggap kata sandi awal lagi
            $data['waktu_ganti_sandi'] = $self ? now() : null;
        }

        $user->update($data);

        if ($passwordReset) {
            $user->endSessions($self ? $request->session()->getId() : null);
        }

        return back()->with('success', 'Data akun berhasil diperbarui.');
    }

    private function validateUser(Request $request, ?Pengguna $user = null): array
    {
        $input = $request->validate([
            'nama' => 'required|string|max:255',
            'email' => [...Pengguna::aturanEmail(), Rule::unique('pengguna', 'email')->ignore($user?->id_pengguna, 'id_pengguna')],
            'role' => ['required', 'exists:peran,nama_peran', Rule::in($request->user()->peranYangBolehDiberikan())],
            'id_murid' => ['nullable', 'exists:murid,id_murid', Rule::unique('pengguna', 'id_murid')->ignore($user?->id_pengguna, 'id_pengguna')],
            'status_aktif' => 'required|boolean',
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6'],
        ], [
            'id_murid.unique' => 'Murid tersebut sudah terhubung dengan akun lain.',
            'role.in' => 'Anda tidak dapat memberikan hak akses tersebut. Akun pemilik hanya dapat dibuat oleh pemilik.',
        ]);

        $data = [
            'nama' => $input['nama'],
            'email' => mb_strtolower(trim($input['email'])),
            'id_peran' => Peran::where('nama_peran', $input['role'])->firstOrFail()->id_peran,
            'id_murid' => $input['role'] === 'murid' ? ($input['id_murid'] ?? null) : null,
            'status_aktif' => (bool) $input['status_aktif'],
        ];

        if (filled($input['password'] ?? null)) {
            $data['kata_sandi'] = Hash::make($input['password']);
        }

        return $data;
    }
}
