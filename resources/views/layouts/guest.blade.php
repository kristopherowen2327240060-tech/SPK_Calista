<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head')
</head>
<body>
<div class="auth">
    <div class="auth-art">
        <div class="brand p-0">
            <span class="brand-mark"><i class="bi bi-music-note-beamed"></i></span>
            <span><b>Calista Music</b><small>Palembang</small></span>
        </div>
        <div style="margin-bottom: 38%">
            <h1>Setiap murid, dinilai dengan adil.</h1>
            <p class="mt-3">Sistem pendukung keputusan pemilihan murid berprestasi dengan metode hybrid SAW dan TOPSIS.</p>
        </div>
        <div class="keys" aria-hidden="true">
            {{-- Tuts hitam: 2 oktaf (C# D# F# G# A#) di atas 14 tuts putih --}}
            @foreach([1, 2, 4, 5, 6, 8, 9, 11, 12, 13] as $k)
                <i style="left: {{ $k * 100 / 14 }}%"></i>
            @endforeach
        </div>
    </div>
    <div class="auth-form">
        <div>
            <div class="brand">
                <span class="brand-mark"><i class="bi bi-music-note-beamed"></i></span>
                <span><b>Calista Music</b><small>SPK Murid Berprestasi</small></span>
            </div>
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
