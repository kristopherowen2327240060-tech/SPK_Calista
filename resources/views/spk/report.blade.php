@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
<div class="page-head no-print">
    <div>
        <h1>Laporan</h1>
        <p>Tiga murid terbaik per instrumen, siap dicetak atau disimpan sebagai PDF.</p>
    </div>
    <div class="actions">@include('partials.periode', ['rute' => 'report.index'])<button type="button" onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i>Cetak / simpan PDF</button></div>
</div>

<div class="panel">
    <div class="panel-body p-md-5">
        <div class="text-center pb-4 mb-4" style="border-bottom: 3px double var(--c-ink)">
            <h2 class="fw-bold mb-1">Yayasan Calista Music Palembang</h2>
            <div>Laporan Hasil Seleksi Murid Berprestasi Berdasarkan Kategori Instrumen Musik</div>
            <div class="fw-semibold">Periode {{ $periode->nama() }}</div>
        </div>

        @forelse($results as $instrument => $rows)
            <div class="keep mb-4">
                <h3 class="h6 fw-bold">Instrumen: {{ $instrument }}</h3>
                <table class="table table-bordered">
                    <thead><tr><th class="text-center">Peringkat</th><th>Kode</th><th>Nama murid</th><th class="text-end">Skor SAW</th><th class="text-end">Nilai preferensi</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td class="text-center fw-bold">{{ $row['rank'] }}</td>
                            <td>{{ $row['kode'] }}</td>
                            <td class="{{ $row['is_best'] ? 'fw-bold' : '' }}">{{ $row['nama'] }}</td>
                            <td class="text-end num">{{ number_format($row['saw_score'], 4, ',', '.') }}</td>
                            <td class="text-end num fw-bold">{{ number_format($row['preference'], 4, ',', '.') }}</td>
                            <td>{{ $row['is_best'] ? 'Berprestasi' : 'Belum terpilih' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="empty"><i class="bi bi-file-earmark"></i><b>Belum ada hasil</b>Lengkapi nilai murid terlebih dahulu.</div>
        @endforelse

        <p class="text-muted small">Bobot: @foreach($criteria as $c){{ $c->kode_kriteria }} {{ $c->nama_kriteria }} ({{ number_format($c->bobot / max($criteria->sum('bobot'), 1e-9) * 100, 2, ',', '.') }}%)@unless($loop->last), @endunless @endforeach</p>

        <div class="keep row mt-5">
            <div class="col-7"></div>
            <div class="col-5 text-center">
                <div>Palembang, {{ now()->translatedFormat('d F Y') }}</div>
                <div class="fw-semibold">Pimpinan Yayasan Calista Music</div>
                <div style="height: 84px"></div>
                <div class="fw-bold d-inline-block px-3" style="border-bottom: 1px solid var(--c-ink)">Ricky Febriansyah, S.E</div>
            </div>
        </div>
    </div>
</div>
@endsection
