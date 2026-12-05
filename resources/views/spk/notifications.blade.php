@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<div class="page-head">
    <div>
        <h1>Notifikasi</h1>
        <p>Pemberitahuan hasil perankingan murid berprestasi. Notifikasi dikirim setelah periode ujian ditutup dan hasilnya final.</p>
    </div>
</div>

<div class="panel">
    @forelse($items as $n)
        <div class="notif-item {{ $n->dibaca_pada ? '' : 'unread' }}">
            <span class="notif-icon"><i class="bi bi-trophy-fill"></i></span>
            <div class="flex-grow-1">
                <div class="d-flex flex-wrap justify-content-between gap-2">
                    <b>{{ $n->judul }}</b>
                    <span class="d-flex gap-2 align-items-center">
                        @unless($n->dibaca_pada)<span class="tag brass">Baru</span>@endunless
                        <span class="tag ok"><i class="bi bi-calendar-check"></i> {{ $n->periode->nama() }}</span>
                    </span>
                </div>
                <div class="mt-1">{{ $n->pesan }}</div>
                <div class="small text-muted mt-1">
                    {{ $n->dibuat_pada?->locale('id')->translatedFormat('d F Y, H:i') }} &middot;
                    <a href="{{ route('student.grades', ['periode' => $n->id_periode]) }}">Lihat transkrip periode ini</a>
                </div>
            </div>
        </div>
    @empty
        <div class="empty"><i class="bi bi-bell-slash"></i><b>Belum ada notifikasi</b>Notifikasi muncul bila Anda meraih peringkat 1 di instrumen Anda setelah periode ujian ditutup.</div>
    @endforelse
</div>
@endsection
