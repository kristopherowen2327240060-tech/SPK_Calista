@extends('layouts.app')
@section('title', 'Input Nilai C3')

@section('content')
<div class="page-head">
    <div>
        <h1>Input nilai C3</h1>
        <p><span class="tag ok me-1"><i class="bi bi-calendar-check"></i> {{ $periode->nama() }}</span> {{ $criterionC3->nama_kriteria }}. Isi tiap indikator 1 sampai 100; rata-rata dikonversi otomatis ke skala 1 sampai 5.</p>
    </div>
    <div class="actions"><a href="{{ route('evaluations.index') }}" class="btn btn-line">Lihat semua nilai</a></div>
</div>

<div class="chips mb-3">
    <span class="tag ok">90–100: Sangat baik (5)</span>
    <span class="tag teal">80–89: Baik (4)</span>
    <span class="tag">70–79: Cukup (3)</span>
    <span class="tag wait">60–69: Kurang (2)</span>
    <span class="tag no">&lt; 60: Sangat kurang (1)</span>
</div>

<form action="{{ route('evaluations.c3.store') }}" method="POST" id="form-c3">
    @csrf
    <div class="panel">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Murid</th>
                        @foreach($indicators as $ind)<th class="text-center" style="white-space:normal;min-width:104px">{{ $ind->nama_indikator }}</th>@endforeach
                        <th class="text-center">Rata-rata</th><th>Kategori</th><th class="text-center">Nilai C3</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($students as $student)
                    @php($eval = $evaluations[$student->id_murid] ?? null)
                    {{-- Sudah ada rincian indikator: tampil terkunci, guru klik Edit untuk mengubah. Setelah validasi gagal, baris yang sedang diisi tetap terbuka. --}}
                    @php($terkunci = $eval && $eval->nilaiIndikator->isNotEmpty() && ! old("indikator.{$student->id_murid}"))
                    <tr data-row data-locked="{{ $terkunci ? 1 : 0 }}">
                        <td><b>{{ $student->nama_murid }}</b><div class="small text-muted"><span class="code">{{ $student->kode_murid }}</span> {{ $student->instrumen->nama_instrumen }}</div>
                            @if($eval && $eval->nilaiIndikator->isNotEmpty())
                                <div class="d-flex align-items-center gap-1 mt-1 text-nowrap">
                                    <span class="tag ok" data-status>Tersimpan</span>
                                    <button type="button" class="btn btn-line btn-sm" data-edit><i class="bi bi-pencil"></i>Edit</button>
                                    <button type="button" class="btn btn-line btn-sm" data-cancel hidden>Batal</button>
                                </div>
                            @endif
                        </td>
                        @foreach($indicators as $ind)
                            <td><input type="text" name="indikator[{{ $student->id_murid }}][{{ $ind->id_indikator }}]" inputmode="numeric" maxlength="3" pattern="100|[1-9][0-9]?" title="Isi angka 1 sampai 100"
                                aria-label="{{ $ind->nama_indikator }}, {{ $student->nama_murid }}" placeholder="1–100"
                                value="{{ old("indikator.{$student->id_murid}.{$ind->id_indikator}", $eval?->nilaiIndikator->firstWhere('id_indikator', $ind->id_indikator)?->nilai) }}"
                                data-saved="{{ $eval?->nilaiIndikator->firstWhere('id_indikator', $ind->id_indikator)?->nilai }}"
                                @disabled($terkunci) class="form-control text-center px-1 c3-input"></td>
                        @endforeach
                        <td class="text-center num fw-semibold" data-avg>–</td>
                        <td data-cat><span class="tag">Belum diisi</span></td>
                        <td class="text-center"><span class="point" data-score data-saved="{{ $eval?->nilai }}">{{ $eval?->nilai ?? '–' }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty">Belum ada murid aktif.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="panel-foot">
            <span class="text-muted">Nilai yang sudah tersimpan terkunci; klik <b>Edit</b> untuk mengubahnya. Baris yang kosong tidak mengubah nilai sebelumnya.</span>
            <button class="btn btn-primary"><i class="bi bi-check2"></i>Simpan nilai C3</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const scale = [[90, 5, 'Sangat baik', 'ok'], [80, 4, 'Baik', 'teal'], [70, 3, 'Cukup', ''], [60, 2, 'Kurang', 'wait'], [-1, 1, 'Sangat kurang', 'no']];
    document.querySelectorAll('[data-row]').forEach(row => {
        const inputs = [...row.querySelectorAll('input')];
        const edit = row.querySelector('[data-edit]'), cancel = row.querySelector('[data-cancel]'), status = row.querySelector('[data-status]');
        // Terkunci = input nonaktif (tidak ikut terkirim, jadi nilai tersimpan tidak berubah)
        const setLocked = locked => {
            inputs.forEach(i => { i.disabled = locked; });
            if (edit) { edit.hidden = !locked; cancel.hidden = locked; }
            if (status) { status.textContent = locked ? 'Tersimpan' : 'Sedang diedit'; status.className = 'tag ' + (locked ? 'ok' : 'wait'); }
        };
        edit?.addEventListener('click', () => { setLocked(false); inputs[0].focus(); });
        cancel?.addEventListener('click', () => {
            inputs.forEach(i => { i.value = i.dataset.saved; });
            setLocked(true);
            update();
        });
        if (edit && row.dataset.locked !== '1') setLocked(false);
        const update = () => {
            const values = inputs.map(i => parseInt(i.value, 10)).filter(v => v >= 1 && v <= 100);
            const avgEl = row.querySelector('[data-avg]'), catEl = row.querySelector('[data-cat]'), scoreEl = row.querySelector('[data-score]');
            if (!values.length) {
                avgEl.textContent = '–';
                catEl.innerHTML = `<span class="tag">${scoreEl.dataset.saved ? 'Tanpa rincian' : 'Belum diisi'}</span>`;
                scoreEl.textContent = scoreEl.dataset.saved || '–';
                return;
            }
            const avg = values.reduce((a, b) => a + b, 0) / values.length;
            const [, score, label, tone] = scale.find(s => avg >= s[0]);
            avgEl.textContent = avg.toFixed(1).replace('.', ',');
            catEl.innerHTML = `<span class="tag ${tone}">${label}</span>`;
            scoreEl.textContent = score;
        };
        // Hanya angka 1-100: huruf dibuang, nilai di atas 100 otomatis menjadi 100, angka 0 ditandai salah.
        inputs.forEach(i => i.addEventListener('input', () => {
            let v = i.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 3);
            if (v !== '' && parseInt(v, 10) > 100) v = '100';
            i.value = v;
            i.classList.toggle('is-invalid', v !== '' && parseInt(v, 10) < 1);
            update();
        }));
        update();
    });

    // Jangan kirim bila masih ada nilai di luar 1-100 (fase capture: sebelum pencegah kirim ganda di calista.js).
    document.addEventListener('submit', e => {
        if (e.target.id !== 'form-c3') return;
        const salah = [...e.target.querySelectorAll('.c3-input:not(:disabled)')]
            .find(i => i.value !== '' && !(parseInt(i.value, 10) >= 1 && parseInt(i.value, 10) <= 100));
        if (salah) {
            e.preventDefault();
            salah.classList.add('is-invalid');
            salah.focus();
            alert('Nilai indikator harus 1 sampai 100.');
        }
    }, true);
</script>
@endpush
