@extends('layouts.app')
@section('title', $student ? 'Edit Nilai' : 'Input Nilai')

@if(! $student)
    @push('styles')<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">@endpush
@endif

@section('content')
<div class="page-head">
    <div>
        <h1>{{ $student ? 'Edit nilai '.$student->nama_murid : 'Input nilai evaluasi' }}</h1>
        <p><span class="tag ok me-1"><i class="bi bi-calendar-check"></i> {{ $periode->nama() }}</span> {{ $student ? $student->kode_murid.', '.$student->instrumen->nama_instrumen : 'Pilih murid, lalu beri nilai 1 (sangat kurang) sampai 5 (sangat baik).' }}</p>
    </div>
</div>

<form class="form-narrow" method="POST" action="{{ $student ? route('evaluations.update', $student->id_murid) : route('evaluations.store') }}">
    @csrf @if($student) @method('PUT') @endif
    <div class="panel">
        <div class="panel-body">
            @if(! $student)
                <div class="mb-3">
                    <label for="id_murid" class="form-label">Murid</label>
                    <select name="id_murid" id="id_murid" required>
                        <option value="">Ketik nama atau kode murid</option>
                        @foreach($students as $s)
                            <option value="{{ $s->id_murid }}" @selected(old('id_murid') == $s->id_murid)>{{ $s->kode_murid }} - {{ $s->nama_murid }} ({{ $s->instrumen->nama_instrumen }})</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @foreach($criteria as $c)
                <div class="score-row">
                    <div>
                        <b>{{ $c->kode_kriteria }} &nbsp;{{ $c->nama_kriteria }}</b>
                        <div class="text-muted small">{{ $c->keterangan() }}</div>
                    </div>
                    @if($c->isOtomatis())
                        <div class="text-end">
                            <span class="point" data-auto="{{ $c->id_kriteria }}">{{ $scores[$c->id_kriteria] ?? '–' }}</span>
                            <div class="small mt-1">
                                @if($c->kode_kriteria === 'C3')<span class="text-muted">Hanya diisi guru</span>
                                @else<a href="{{ route('achievements.index', ['status' => 'all']) }}">Dari bukti prestasi</a>@endif
                            </div>
                        </div>
                    @else
                        <div class="seg" role="radiogroup" aria-label="Nilai {{ $c->kode_kriteria }}">
                            @for($i = 1; $i <= 5; $i++)
                                <label><input type="radio" name="nilai[{{ $c->id_kriteria }}]" value="{{ $i }}" required @checked((string) old("nilai.{$c->id_kriteria}", $scores[$c->id_kriteria] ?? '') === (string) $i)>{{ $i }}</label>
                            @endfor
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="panel-foot">
            <a href="{{ route('evaluations.index') }}" class="btn btn-line">Kembali</a>
            <button class="btn btn-primary">Simpan nilai</button>
        </div>
    </div>
</form>
@endsection

@if(! $student)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<script>
    // Nilai yang sudah ada langsung ditampilkan saat murid dipilih.
    const existing = @json($students->mapWithKeys(fn ($s) => [$s->id_murid => (object) $s->penilaian->pluck('nilai', 'id_kriteria')->all()]));
    new TomSelect('#id_murid', {
        create: false,
        onChange(id) {
            const scores = existing[id] || {};
            document.querySelectorAll('.seg input').forEach(r => {
                const cid = r.name.match(/\d+/)[0];
                r.checked = String(scores[cid] ?? '') === r.value;
            });
            document.querySelectorAll('[data-auto]').forEach(el => { el.textContent = scores[el.dataset.auto] ?? '–'; });
        },
    });
</script>
@endpush
@endif
