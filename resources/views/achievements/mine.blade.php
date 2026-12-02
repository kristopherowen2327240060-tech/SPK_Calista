@extends('layouts.app')
@section('title', 'Bukti Prestasi')

@section('content')
@php($canSend = $student && $student->isActive())
<div class="page-head">
    <div>
        <h1>Bukti prestasi</h1>
        <p>Kirim bukti keikutsertaan acara musik di luar Calista Music. Admin akan memeriksanya sebelum nilai C5 berubah.</p>
    </div>
    @if($canSend)<div class="actions"><a href="{{ route('achievements.create') }}" class="btn btn-primary"><i class="bi bi-upload"></i>Kirim bukti</a></div>@endif
</div>

@if(! $student)
    <div class="panel"><div class="empty"><i class="bi bi-person-x"></i><b>Akun belum terhubung</b>Hubungi admin agar akun Anda dihubungkan dengan data murid.</div></div>
@else
    @unless($canSend)<div class="note mb-3">Status Anda <b>inactive</b>, sehingga tidak dapat mengirim bukti baru.</div>@endunless

    <div class="score-hero">
        <div class="big num">{{ $score }}</div>
        <div>
            <b>Nilai C5 Anda, {{ $periode->nama() }}</b>
            <div>{{ $label }}</div>
            <small>Diambil dari tingkat tertinggi yang disetujui pada periode ini. Tanpa bukti, sistem memberi poin 1.</small>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Riwayat bukti</h2><span class="text-muted">{{ $achievements->count() }} bukti</span></div>
        @forelse($achievements as $item)
            <div class="ach">
                <span class="icon"><i class="bi {{ ['video' => 'bi-camera-video', 'foto' => 'bi-image', 'sertifikat' => 'bi-patch-check'][$item->berkasTerakhir->jenis_bukti] }}"></i></span>
                <div class="grow">
                    <b>{{ $item->nama_acara }}</b>
                    <div class="text-muted">{{ $item->tingkat->nama_tingkat }}, {{ $item->tanggal_acara->translatedFormat('d F Y') }}</div>
                    <div class="small text-muted">{{ $item->periode->nama() }}@unless($item->periode->isAktif()) <i class="bi bi-lock" title="Periode sudah ditutup"></i>@endunless</div>
                    @if($item->status === 'disetujui' && $item->hasil()?->id_tingkat !== $item->id_tingkat)
                        <div class="small mt-1">Kategori disesuaikan admin: <b>{{ $item->hasil()->tingkat->nama_tingkat }}</b></div>
                    @endif
                    @if($item->hasil()?->catatan)<div class="note {{ $item->status === 'ditolak' ? 'red' : '' }} mt-2 py-2 small"><b>Catatan admin:</b> {{ $item->hasil()?->catatan }}</div>@endif
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if($item->status === 'disetujui')<span class="point" title="Poin C5">{{ $item->poin() }}</span>@endif
                    <span class="tag dot {{ ['menunggu' => 'wait', 'disetujui' => 'ok', 'ditolak' => 'no'][$item->status] }}">{{ $item->labelStatus() }}</span>
                    <a class="btn btn-line btn-sm" href="{{ route('achievements.file', $item) }}" target="_blank">Lihat</a>
                    @if($canSend && $item->status !== 'disetujui' && ! $item->terkunci())<a class="btn btn-line btn-sm" href="{{ route('achievements.edit', $item) }}">{{ $item->status === 'ditolak' ? 'Perbaiki' : 'Edit' }}</a>@endif
                </div>
            </div>
        @empty
            <div class="empty"><i class="bi bi-award"></i><b>Belum ada bukti</b>Jika belum pernah ikut acara eksternal, Anda tidak perlu mengirim apa pun.</div>
        @endforelse
    </div>
@endif
@endsection
