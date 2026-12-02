@extends('layouts.app')
@section('title', 'Nilai Evaluasi')

@section('content')
@php($manage = auth()->user()->canManage() && $periode->isAktif())
<div class="page-head">
    <div>
        <h1>Nilai evaluasi</h1>
        <p><b>{{ $periode->nama() }}</b>. Skala 1 sampai 5. C3 hanya diisi oleh guru, C5 dari bukti prestasi yang disetujui admin.</p>
    </div>
    <div class="actions">
        @if(auth()->user()->namaPeran() === 'guru' && $periode->isAktif())<a href="{{ route('evaluations.c3.create') }}" class="btn btn-primary"><i class="bi bi-pencil-square"></i>Input nilai C3</a>@endif
        @if($manage)<a href="{{ route('evaluations.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i>Input nilai</a>@endif
    </div>
</div>

<div class="filters">
    <div class="chips" aria-label="Filter status">
        @foreach(['active' => 'Murid active', 'inactive' => 'Murid inactive'] as $key => $label)
            <a class="chip {{ $status === $key ? 'on' : '' }}" href="{{ route('evaluations.index', array_filter(['status' => $key, 'instrumen' => $instrument, 'periode' => $periode->id_periode])) }}">{{ $label }}</a>
        @endforeach
    </div>
    @include('partials.periode', ['rute' => 'evaluations.index', 'params' => ['status' => $status, 'instrumen' => $instrument]])
    <form method="GET" action="{{ route('evaluations.index') }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="hidden" name="periode" value="{{ $periode->id_periode }}">
        <select name="instrumen" class="form-select" aria-label="Filter instrumen" onchange="this.form.submit()">
            <option value="">Semua instrumen</option>
            @foreach($instruments as $inst)
                <option value="{{ $inst->id_instrumen }}" @selected((string) $instrument === (string) $inst->id_instrumen)>{{ $inst->nama_instrumen }}</option>
            @endforeach
        </select>
    </form>
</div>

@unless($periode->isAktif())
    <div class="note mb-3"><i class="bi bi-lock me-2"></i>{{ $periode->nama() }} sudah ditutup. Nilai pada periode ini adalah transkrip dan tidak bisa diubah.</div>
@endunless

<div class="panel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Murid</th><th>Instrumen</th>
                    @foreach($criteria as $c)<th class="text-center" title="{{ $c->nama_kriteria }}">{{ $c->kode_kriteria }}</th>@endforeach
                    <th>Kelengkapan</th>@if($manage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse($students as $student)
                @php($scores = $student->penilaian->pluck('nilai', 'id_kriteria'))
                @php($missing = $criteria->filter(fn ($c) => ! $scores->has($c->id_kriteria)))
                <tr>
                    <td><b>{{ $student->nama_murid }}</b><div class="code small">{{ $student->kode_murid }}</div></td>
                    <td><span class="tag">{{ $student->instrumen->nama_instrumen }}</span></td>
                    @foreach($criteria as $c)
                        <td class="text-center">
                            @if($scores->has($c->id_kriteria))<span class="point">{{ $scores[$c->id_kriteria] }}</span>@else<span class="point none" title="Belum dinilai">&ndash;</span>@endif
                        </td>
                    @endforeach
                    <td>
                        @if($missing->isEmpty())<span class="tag ok">Lengkap</span>@else<span class="tag wait">Kurang {{ $missing->pluck('kode_kriteria')->join(', ') }}</span>@endif
                    </td>
                    @if($manage)<td class="text-end"><a href="{{ route('evaluations.edit', $student->id_murid) }}" class="btn btn-line btn-sm"><i class="bi bi-pencil"></i>Edit</a></td>@endif
                </tr>
            @empty
                <tr><td colspan="{{ count($criteria) + 4 }}"><div class="empty"><i class="bi bi-clipboard"></i><b>Tidak ada data</b>{{ $periode->isAktif() ? 'Tidak ada murid untuk filter ini.' : 'Tidak ada nilai murid untuk filter ini pada periode tersebut.' }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="panel-foot text-muted small">
        <span>@foreach($criteria as $c)<b>{{ $c->kode_kriteria }}</b> {{ $c->nama_kriteria }}@unless($loop->last) &nbsp;&middot;&nbsp; @endunless @endforeach</span>
    </div>
</div>
@endsection
