@extends('layouts.app')
@section('title', 'Bukti Prestasi C5')

@section('content')
<div class="page-head">
    <div>
        <h1>Bukti prestasi C5</h1>
        <p>{{ auth()->user()->isAdmin() ? 'Periksa apakah bukti sesuai dengan tingkat keikutsertaan yang dipilih murid.' : 'Bukti yang dikirim murid. Pemeriksaan dilakukan oleh admin.' }}</p>
    </div>
</div>

<div class="filters">
<div class="chips" aria-label="Filter status">
    @foreach(\App\Models\Prestasi::STATUS + ['all' => 'Semua'] as $key => $label)
        <a class="chip {{ $status === $key ? 'on' : '' }}" href="{{ route('achievements.index', ['status' => $key, 'periode' => $periode->id_periode]) }}">{{ $label }} <span class="num">{{ $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0) }}</span></a>
    @endforeach
</div>
@include('partials.periode', ['rute' => 'achievements.index', 'params' => ['status' => $status]])
</div>
@unless($periode->isAktif())
    <div class="note mb-3"><i class="bi bi-lock me-2"></i>{{ $periode->nama() }} sudah ditutup. Bukti pada periode ini hanya bisa dilihat.</div>
@endunless

<div class="panel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Murid</th><th>Acara</th><th>Tingkat pilihan murid</th><th>Bukti</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($achievements as $item)
                <tr>
                    <td><b>{{ $item->murid->nama_murid }}</b><div class="small text-muted"><span class="code">{{ $item->murid->kode_murid }}</span> {{ $item->murid->instrumen->nama_instrumen }}</div></td>
                    <td style="min-width:180px">{{ $item->nama_acara }}<div class="small text-muted">{{ $item->tanggal_acara->translatedFormat('d M Y') }}</div></td>
                    <td style="min-width:200px">{{ $item->tingkat->nama_tingkat }} <span class="text-muted">({{ $item->tingkat->poin }} poin)</span></td>
                    <td>{{ ucfirst($item->berkasTerakhir->jenis_bukti) }}</td>
                    <td>
                        <span class="tag dot {{ ['menunggu' => 'wait', 'disetujui' => 'ok', 'ditolak' => 'no'][$item->status] }}">{{ $item->labelStatus() }}</span>
                        @if($item->status === 'disetujui')<div class="small text-muted mt-1">{{ $item->poin() }} poin</div>@endif
                    </td>
                    <td class="text-end"><a class="btn btn-sm {{ $item->status === 'menunggu' && auth()->user()->isAdmin() && $periode->isAktif() ? 'btn-primary' : 'btn-line' }}" href="{{ route('achievements.show', $item) }}">{{ $item->status === 'menunggu' && auth()->user()->isAdmin() && $periode->isAktif() ? 'Periksa' : 'Lihat' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><i class="bi bi-inbox"></i><b>Tidak ada bukti</b>{{ $status === 'menunggu' ? 'Semua bukti sudah diperiksa.' : 'Belum ada bukti dengan status ini.' }}</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
