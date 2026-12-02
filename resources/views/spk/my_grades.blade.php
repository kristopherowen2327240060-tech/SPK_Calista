@extends('layouts.app')
@section('title', 'Transkrip Nilai')

@section('content')
<div class="print-only text-center pb-3 mb-4" style="border-bottom: 3px double var(--c-ink)">
    <div class="fs-4 fw-bold">Yayasan Calista Music Palembang</div>
    <div>Transkrip Nilai Murid, {{ $periode->nama() }}</div>
</div>
<div class="page-head no-print">
    <div>
        <h1>Transkrip nilai</h1>
        <p>Halaman ini hanya menampilkan nilai Anda sendiri. Pilih periode untuk melihat nilai ujian sebelumnya.</p>
    </div>
    @if($student)
        <div class="actions no-print">@include('partials.periode', ['rute' => 'student.grades'])<button type="button" onclick="window.print()" class="btn btn-line"><i class="bi bi-printer"></i>Cetak transkrip</button></div>
    @endif
</div>

@if(! $student)
    <div class="panel"><div class="empty"><i class="bi bi-person-x"></i><b>Akun belum terhubung</b>Hubungi admin agar akun Anda dihubungkan dengan data murid.</div></div>
@else
    @unless($periode->isAktif())
        <div class="note mb-3"><i class="bi bi-lock me-2"></i>Transkrip {{ $periode->nama() }}. Nilai periode ini sudah final.</div>
    @endunless
    @unless($student->isActive())
        <div class="note mb-3">Status Anda <b>inactive</b>. Nilai tetap bisa dilihat, tetapi tidak ikut perankingan.</div>
    @endunless

    <div class="panel">
        <div class="panel-body d-flex flex-wrap align-items-center gap-3">
            <span class="avatar" style="width:54px;height:54px;font-size:1.25rem">{{ mb_strtoupper(mb_substr($student->nama_murid, 0, 1)) }}</span>
            <div class="flex-grow-1"><div class="fs-5 fw-bold">{{ $student->nama_murid }}</div><div class="text-muted">{{ $student->kode_murid }}, {{ $student->instrumen->nama_instrumen }}</div></div>
            <span class="tag dot {{ $student->isActive() ? 'ok' : '' }}">{{ ucfirst($student->status) }}</span>
        </div>
    </div>

    @php($filled = $criteria->filter(fn ($c) => $scores->has($c->id_kriteria)))
    <div class="panel">
        <div class="panel-head"><h2>Rincian nilai {{ $periode->nama() }}</h2><span class="text-muted">Skala 1 sampai 5</span></div>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Kode</th><th>Kriteria</th><th class="text-end">Bobot</th><th class="text-center">Nilai</th><th>Predikat</th></tr></thead>
                <tbody>
                @foreach($criteria as $c)
                    @php($score = $scores[$c->id_kriteria] ?? null)
                    <tr>
                        <td class="code">{{ $c->kode_kriteria }}</td>
                        <td style="min-width: 230px"><b>{{ $c->nama_kriteria }}</b><div class="text-muted small">{{ $c->keterangan() }}</div></td>
                        <td class="text-end num">{{ number_format($c->bobot / max($totalWeight, 1e-9) * 100, 2, ',', '.') }}%</td>
                        <td class="text-center">@if($score !== null)<span class="point">{{ $score }}</span>@else<span class="point none">&ndash;</span>@endif</td>
                        <td style="min-width: 150px">
                            @if($score === null)<span class="tag">Belum dinilai</span>
                            @elseif($c->kode_kriteria === 'C5'){{ $tingkat[$score] ?? '-' }}
                            @else{{ \App\Models\Penilaian::PREDIKAT[(int) $score] ?? '-' }}@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="panel-foot">
            <span class="text-muted">{{ $filled->count() }} dari {{ $criteria->count() }} kriteria sudah dinilai</span>
            @if($filled->isNotEmpty())<span>Rata-rata nilai <b class="num">{{ number_format($filled->avg(fn ($c) => $scores[$c->id_kriteria]), 2, ',', '.') }}</b></span>@endif
        </div>
    </div>

    <p class="text-muted small mt-3">
        Keterangan C1 sampai C4: @foreach(\App\Models\Penilaian::PREDIKAT as $n => $label){{ $n }} = {{ $label }}@unless($loop->last), @endunless @endforeach
    </p>
    <div class="print-only text-end mt-5">Palembang, {{ now()->translatedFormat('d F Y') }}</div>

    @if($student->isActive() && $periode->isAktif())
        <div class="panel no-print"><div class="panel-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div><b>Punya prestasi atau pernah tampil di acara luar?</b><div class="text-muted">Kirim foto, video, atau sertifikat untuk menaikkan nilai C5.</div></div>
            <a href="{{ route('achievements.mine') }}" class="btn btn-primary">Buka bukti prestasi</a>
        </div></div>
    @endif
@endif
@endsection
