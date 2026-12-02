@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
@php($me = auth()->user())
<div class="page-head">
    <div>
        <h1>Selamat datang, {{ $me->nama }}</h1>
        <p>Ringkasan penilaian murid berprestasi Yayasan Calista Music Palembang, <b>{{ $periode->nama() }}</b>.</p>
    </div>
    <div class="actions">
        <a href="{{ route('spk.calculate') }}" class="btn btn-primary"><i class="bi bi-trophy"></i>Lihat perankingan</a>
    </div>
</div>

<div class="stats">
    <a class="stat" href="{{ route('students.index') }}"><span><i class="bi bi-people"></i>Murid aktif</span><b class="num">{{ $totalActive }}</b></a>
    <a class="stat" href="{{ route('evaluations.index') }}"><span><i class="bi bi-clipboard-check"></i>Nilai lengkap</span><b class="num">{{ $totalComplete }}<small class="fs-6 fw-normal text-muted"> dari {{ $totalActive }}</small></b></a>
    <a class="stat" href="{{ route('students.index', ['status' => 'inactive']) }}"><span><i class="bi bi-person-dash"></i>Murid inactive</span><b class="num">{{ $totalInactive }}</b></a>
    @if($me->canManage())
        <a class="stat {{ $totalPending ? 'attention' : '' }}" href="{{ route('achievements.index') }}"><span><i class="bi bi-hourglass-split"></i>Bukti menunggu</span><b class="num">{{ $totalPending }}</b></a>
    @endif
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel h-100">
            <div class="panel-head"><h2>Peringkat pertama per instrumen</h2></div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Instrumen</th><th>Murid</th><th class="text-end">Nilai preferensi</th></tr></thead>
                    <tbody>
                    @forelse($winners as $instrument => $row)
                        <tr>
                            <td>{{ $instrument }}</td>
                            <td><span class="rank first me-2" style="width:28px;height:28px"><i class="bi bi-trophy-fill small"></i></span><b>{{ $row['nama'] }}</b></td>
                            <td class="text-end num fw-bold">{{ number_format($row['preference'], 4, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3"><div class="empty"><i class="bi bi-clipboard"></i><b>Belum ada hasil</b>Lengkapi nilai C1 sampai C5 murid terlebih dahulu.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel h-100">
            <div class="panel-head"><h2>Murid aktif per instrumen</h2></div>
            <div class="panel-body">
                @forelse($instrumentStats as $stat)
                    <div class="bar-row">
                        <span>{{ $stat->nama_instrumen }}</span>
                        <div class="bar"><i style="width: {{ $stat->total / max(1, $instrumentStats->max('total')) * 100 }}%"></i></div>
                        <span class="num text-end">{{ $stat->total }} murid</span>
                    </div>
                @empty
                    <div class="empty">Belum ada murid aktif.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@if($me->canManage() && $pending->isNotEmpty())
    <div class="panel mt-3">
        <div class="panel-head"><h2>Bukti prestasi yang menunggu</h2><a href="{{ route('achievements.index') }}" class="btn btn-line btn-sm">Lihat semua</a></div>
        @foreach($pending as $item)
            <div class="ach">
                <div class="grow"><b>{{ $item->murid->nama_murid }}</b><div class="text-muted">{{ $item->nama_acara }}, {{ $item->tingkat->nama_tingkat }}</div></div>
                <a href="{{ route('achievements.show', $item) }}" class="btn btn-line btn-sm">{{ $me->isAdmin() ? 'Periksa' : 'Lihat' }}</a>
            </div>
        @endforeach
    </div>
@endif
@endsection
