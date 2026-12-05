<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body>
@php
    $me = auth()->user();
    $periodeAktif = \App\Models\PeriodeUjian::aktif();
    // Pemilik melihat jumlah pengajuan buka kembali periode yang menunggu keputusannya
    $pengajuanCount = $me->namaPeran() === 'pemilik' ? \App\Models\PengajuanBukaPeriode::where('status', 'menunggu')->count() : 0;
    $pendingCount = $me->canManage() ? \App\Models\Prestasi::where('id_periode', $periodeAktif->id_periode)->where('status', 'menunggu')->count() : 0;
    // Murid melihat jumlah notifikasi (murid berprestasi) yang belum dibaca
    $notifCount = $me->namaPeran() === 'murid' && $me->id_murid ? \App\Models\Notifikasi::where('id_murid', $me->id_murid)->belumDibaca()->count() : 0;
    $roleLabel = ['admin' => 'Admin', 'pemilik' => 'Pemilik', 'guru' => 'Guru', 'murid' => 'Murid'][$me->namaPeran()] ?? $me->namaPeran();

    // [label grup => [[rute, pola aktif, ikon, teks, jumlah]]]
    $menu = $me->namaPeran() === 'murid'
        ? ['Menu' => [
            ['student.grades', 'spk/my-grades', 'bi-journal-text', 'Transkrip Nilai', 0],
            ['achievements.mine', 'spk/my-achievements*', 'bi-award', 'Bukti Prestasi', 0],
            ['student.notifications', 'spk/notifications', 'bi-bell', 'Notifikasi', $notifCount],
        ]]
        : array_filter([
            'Utama' => [
                ['dashboard', 'spk/dashboard', 'bi-grid-1x2', 'Dashboard', 0],
            ],
            'Data' => array_filter([
                ['students.index', 'spk/students*', 'bi-people', 'Data Murid', 0],
                ['criteria.index', 'spk/criteria*', 'bi-sliders', 'Kriteria & Bobot', 0],
                $me->canManage() ? ['users.index', 'spk/users*', 'bi-person-gear', 'Kelola Akun', 0] : null,
            ]),
            'Penilaian' => array_filter([
                $me->canManage() ? ['periods.index', 'spk/periods*', 'bi-calendar3', 'Periode Ujian', $pengajuanCount] : null,
                ['evaluations.index', ['spk/evaluations', 'spk/evaluations/create', 'spk/evaluations/*/edit'], 'bi-clipboard-check', 'Nilai Evaluasi', 0],
                $me->namaPeran() === 'guru' ? ['evaluations.c3.create', 'spk/evaluations/c3*', 'bi-pencil-square', 'Input Nilai C3', 0] : null,
                $me->canManage() ? ['achievements.index', 'spk/achievements*', 'bi-award', 'Bukti Prestasi C5', $pendingCount] : null,
            ]),
            'Hasil' => [
                ['spk.calculate', 'spk/calculate', 'bi-trophy', 'Perankingan', 0],
                ['report.index', 'spk/report*', 'bi-file-earmark-text', 'Laporan', 0],
            ],
        ]);
@endphp

<header class="topbar">
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Buka menu"><i class="bi bi-list"></i></button>
    <b>Calista Music</b>
</header>

<aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Menu utama">
    <a class="brand" href="{{ $me->homeUrl() }}">
        <span class="brand-mark"><i class="bi bi-music-note-beamed"></i></span>
        <span><b>Calista Music</b><small>SPK Murid Berprestasi</small></span>
    </a>
    <div class="side-label" style="margin-top:.25rem">Periode berjalan</div>
    <div class="px-3 pb-2"><span class="tag ok"><i class="bi bi-calendar-check"></i> {{ $periodeAktif->nama() }}</span></div>
    <nav class="side-nav">
        @foreach($menu as $label => $links)
            <div class="side-label">{{ $label }}</div>
            @foreach($links as [$route, $pattern, $icon, $text, $count])
                @php($active = request()->is(...(array) $pattern))
                <a class="side-link {{ $active ? 'active' : '' }}" href="{{ route($route) }}" @if($active) aria-current="page" @endif>
                    <i class="bi {{ $icon }}"></i>{{ $text }}
                    @if($count > 0)<span class="count" title="{{ $route === 'student.notifications' ? 'Belum dibaca' : 'Menunggu pemeriksaan' }}">{{ $count }}</span>@endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="side-user">
        <span class="avatar">{{ mb_strtoupper(mb_substr($me->nama, 0, 1)) }}</span>
        <div class="who"><b>{{ $me->nama }}</b><small>{{ $roleLabel }}</small></div>
        <a class="btn-logout {{ request()->is('spk/password') ? 'on' : '' }}" href="{{ route('password.edit') }}" title="Ganti kata sandi" aria-label="Ganti kata sandi"><i class="bi bi-key"></i></a>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="btn-logout" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button>
        </form>
    </div>
</aside>

<main class="main">
    <div class="content">
        @include('partials.flash')
        @if($me->usesInitialPassword() && ! request()->is('spk/password'))
            <div class="note no-print mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-shield-lock me-2"></i>Anda masih memakai kata sandi dari admin. Ganti agar hanya Anda yang mengetahuinya.</span>
                <a href="{{ route('password.edit') }}" class="btn btn-line btn-sm">Ganti kata sandi</a>
            </div>
        @endif
        @if($notifCount > 0 && ! request()->is('spk/notifications'))
            <div class="note no-print mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-trophy-fill me-2"></i><b>Selamat!</b> Anda terpilih sebagai murid berprestasi. Ada {{ $notifCount }} notifikasi baru untuk Anda.</span>
                <a href="{{ route('student.notifications') }}" class="btn btn-line btn-sm">Lihat notifikasi</a>
            </div>
        @endif
        @yield('content')
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.calistaOld = @json($errors->any() ? array_filter(old(), 'is_scalar') : (object) []);</script>
<script src="{{ asset('js/calista.js') }}?v={{ filemtime(public_path('js/calista.js')) }}"></script>
@stack('scripts')
</body>
</html>
