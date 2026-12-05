@extends('layouts.app')
@section('title', 'Perankingan')

@section('content')
@php($f = fn ($n, $d = 4) => number_format($n, $d, ',', '.'))
<div class="page-head">
    <div>
        <h1>Perankingan murid berprestasi</h1>
        <p><b>{{ $periode->nama() }}</b>. Metode hybrid SAW-TOPSIS per instrumen. {{ $periode->isAktif() ? 'Hanya murid active dengan nilai C1 sampai C5 lengkap yang dihitung.' : 'Dihitung dari nilai dan bobot yang dikunci saat periode ditutup.' }}</p>
    </div>
    <div class="actions">@include('partials.periode', ['rute' => 'spk.calculate', 'params' => ['instrumen' => $instrumen]])<a href="{{ route('report.index', ['periode' => $periode->id_periode]) }}" class="btn btn-line"><i class="bi bi-file-earmark-text"></i>Buka laporan</a></div>
</div>

@if(count($daftarInstrumen) > 1)
    <div class="chips mb-3 no-print" aria-label="Pilih instrumen">
        @foreach($daftarInstrumen as $nama => $jumlah)
            <a class="chip {{ $instrumen === $nama ? 'on' : '' }}" href="{{ route('spk.calculate', ['periode' => $periode->id_periode, 'instrumen' => $nama]) }}" @if($instrumen === $nama) aria-current="page" @endif>{{ $nama }} <span class="num">{{ $jumlah }}</span></a>
        @endforeach
        <a class="chip {{ $instrumen === 'semua' ? 'on' : '' }}" href="{{ route('spk.calculate', ['periode' => $periode->id_periode, 'instrumen' => 'semua']) }}" @if($instrumen === 'semua') aria-current="page" @endif>Semua instrumen <span class="num">{{ array_sum($daftarInstrumen) }}</span></a>
    </div>
@endif

@forelse($results as $instrument => $g)
    <section class="panel">
        <div class="panel-head"><h2>{{ $instrument }}</h2><span class="text-muted">{{ count($g['rankings']) }} murid dihitung</span></div>
        @if($g['rankings'])
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Peringkat</th><th>Murid</th><th class="text-end">Skor SAW</th><th class="text-end">D+</th><th class="text-end">D&minus;</th><th class="text-end">Nilai preferensi (V)</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    @foreach($g['rankings'] as $row)
                        <tr>
                            <td><span class="rank {{ $row['is_best'] ? 'first' : '' }}">{{ $row['rank'] }}</span></td>
                            <td><b>{{ $row['nama'] }}</b><div class="code small">{{ $row['kode'] }}</div></td>
                            <td class="text-end num">{{ $f($row['saw_score']) }}</td>
                            <td class="text-end num">{{ $f($row['d_plus']) }}</td>
                            <td class="text-end num">{{ $f($row['d_minus']) }}</td>
                            <td class="text-end num fw-bold">{{ $f($row['preference']) }}</td>
                            <td><span class="tag {{ $row['is_best'] ? 'brass' : '' }}">@if($row['is_best'])<i class="bi bi-trophy-fill"></i> @endif{{ $row['is_best'] ? 'Berprestasi' : 'Belum terpilih' }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if(count($g['rankings']) === 1)
                <div class="panel-foot text-muted small">Hanya ada satu murid, jadi tidak ada pembanding: D+ dan D&minus; bernilai 0.</div>
            @endif
        @endif

        @if($g['incomplete'])
            <div class="panel-body border-top">
                <div class="note"><b>Belum dihitung karena nilainya belum lengkap:</b>
                    @foreach($g['incomplete'] as $s)<div>{{ $s['kode'] }} {{ $s['nama'] }}, kurang {{ implode(', ', $s['missing']) }}</div>@endforeach
                </div>
            </div>
        @endif

        @if($g['rankings'])
            <details class="calc">
                <summary>Lihat langkah perhitungan</summary>
                <div class="inner">
                    @foreach([
                        ['1. Matriks keputusan (X)', 'x', 0, null],
                        ['2. Normalisasi SAW (R), benefit: nilai dibagi nilai tertinggi', 'r', 4, 'weights'],
                        ['3. Matriks terbobot (Y = R × W) dan solusi ideal', 'y', 4, 'ideal'],
                    ] as [$title, $key, $decimals, $foot])
                        <h3>{{ $title }}</h3>
                        <div class="table-responsive">
                            <table class="table table-mini">
                                <thead><tr><th>Murid</th>@foreach($g['criteria'] as $c)<th class="text-end">{{ $c->kode_kriteria }}</th>@endforeach</tr></thead>
                                <tbody>
                                @foreach($g[$key] as $sid => $row)
                                    <tr><td>{{ $g['info'][$sid]['nama'] }}</td>@foreach($g['criteria'] as $c)<td class="text-end">{{ $f($row[$c->id_kriteria], $decimals) }}</td>@endforeach</tr>
                                @endforeach
                                @if($foot === 'weights')
                                    <tr class="fw-bold"><td>Bobot (W)</td>@foreach($g['criteria'] as $c)<td class="text-end">{{ $f($g['weights'][$c->id_kriteria]) }}</td>@endforeach</tr>
                                @elseif($foot === 'ideal')
                                    <tr class="fw-bold"><td>Ideal positif (A+)</td>@foreach($g['criteria'] as $c)<td class="text-end">{{ $f($g['ideal_positive'][$c->id_kriteria]) }}</td>@endforeach</tr>
                                    <tr class="fw-bold"><td>Ideal negatif (A&minus;)</td>@foreach($g['criteria'] as $c)<td class="text-end">{{ $f($g['ideal_negative'][$c->id_kriteria]) }}</td>@endforeach</tr>
                                @endif
                                </tbody>
                            </table>
                        </div>
                    @endforeach
                    <h3>4. Nilai preferensi</h3>
                    <p class="mb-0 text-muted">V = D&minus; / (D+ + D&minus;). Skor SAW adalah jumlah baris matriks terbobot. Peringkat diurutkan dari V tertinggi.</p>
                </div>
            </details>
        @endif
    </section>
@empty
    <div class="panel"><div class="empty"><i class="bi bi-trophy"></i><b>Belum ada data</b>Tambahkan murid dan nilai evaluasi terlebih dahulu.</div></div>
@endforelse
@endsection
