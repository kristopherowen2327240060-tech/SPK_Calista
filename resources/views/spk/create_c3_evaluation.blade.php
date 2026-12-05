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

{{-- Pencarian di halaman ini saja (tanpa memuat ulang), agar guru tidak perlu menggulir seluruh daftar murid --}}
<div class="filters c3-filters">
    <div class="search-box">
        <i class="bi bi-search"></i>
        <input type="search" id="c3-cari" class="form-control" placeholder="Cari nama atau kode murid" aria-label="Cari nama atau kode murid" autocomplete="off">
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <select id="c3-instrumen" class="form-select w-auto" aria-label="Filter instrumen">
            <option value="">Semua instrumen</option>
            @foreach($students->pluck('instrumen.nama_instrumen')->unique()->sort() as $nama)<option value="{{ $nama }}">{{ $nama }}</option>@endforeach
        </select>
        <select id="c3-status" class="form-select w-auto" aria-label="Filter status nilai">
            <option value="">Semua status</option>
            <option value="belum">Belum diisi</option>
            <option value="tersimpan">Sudah tersimpan</option>
        </select>
        <span class="text-muted small" id="c3-jumlah" aria-live="polite"></span>
    </div>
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
                    <tr data-row data-locked="{{ $terkunci ? 1 : 0 }}"
                        data-cari="{{ mb_strtolower($student->nama_murid.' '.$student->kode_murid) }}" data-instrumen="{{ $student->instrumen->nama_instrumen }}"
                        data-tersimpan="{{ $eval ? 1 : 0 }}">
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
                @if($students->isNotEmpty())
                    <tr id="c3-kosong" hidden><td colspan="{{ $indicators->count() + 4 }}"><div class="empty"><i class="bi bi-search"></i><b>Murid tidak ditemukan</b>Coba kata kunci atau filter lain.</div></td></tr>
                @endif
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

    // Pencarian & filter. Baris yang disembunyikan tetap ikut terkirim, jadi isian yang sudah diketik tidak hilang.
    (() => {
        const cari = document.getElementById('c3-cari'), inst = document.getElementById('c3-instrumen'), status = document.getElementById('c3-status');
        if (!cari) return;
        const rows = [...document.querySelectorAll('[data-row]')];
        const KEY = 'c3-filter';
        try {
            const saved = JSON.parse(sessionStorage.getItem(KEY) || '{}');
            cari.value = saved.q || ''; inst.value = saved.i || ''; status.value = saved.s || '';
        } catch (e) {}
        const terapkan = () => {
            const q = cari.value.trim().toLowerCase();
            let tampil = 0;
            rows.forEach(r => {
                const cocok = (!q || r.dataset.cari.includes(q))
                    && (!inst.value || r.dataset.instrumen === inst.value)
                    && (!status.value || (status.value === 'tersimpan') === (r.dataset.tersimpan === '1'));
                r.hidden = !cocok;
                if (cocok) tampil++;
            });
            document.getElementById('c3-kosong').hidden = tampil > 0;
            document.getElementById('c3-jumlah').textContent = `Menampilkan ${tampil} dari ${rows.length} murid`;
            try { sessionStorage.setItem(KEY, JSON.stringify({ q: cari.value, i: inst.value, s: status.value })); } catch (e) {}
        };
        cari.addEventListener('input', terapkan);
        inst.addEventListener('change', terapkan);
        status.addEventListener('change', terapkan);
        // Enter di kolom cari tidak mengirim form nilai
        cari.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
        terapkan();
    })();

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
