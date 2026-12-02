@extends('layouts.app')
@section('title', 'Kriteria & Bobot')

@section('content')
@php($manage = auth()->user()->canManage())
<div class="page-head">
    <div>
        <h1>Kriteria &amp; bobot</h1>
        <p>Bobot dinormalisasi otomatis: bobot kriteria dibagi total bobot ({{ rtrim(rtrim(number_format($totalWeight, 2, ',', '.'), '0'), ',') }}).</p>
        <p class="small">Perubahan bobot hanya berlaku untuk periode yang sedang berjalan. Periode yang sudah ditutup tetap memakai bobot saat ditutup.</p>
    </div>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Kode</th><th>Kriteria</th><th>Jenis</th><th class="text-end">Bobot</th><th style="min-width:170px">Bobot ternormalisasi</th>
                    @if($manage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
            @forelse($criteria as $c)
                @php($percent = $totalWeight > 0 ? $c->bobot / $totalWeight * 100 : 0)
                <tr>
                    <td class="code">{{ $c->kode_kriteria }}</td>
                    <td style="min-width:260px"><b>{{ $c->nama_kriteria }}</b><div class="text-muted small">{{ $c->keterangan() }}</div></td>
                    <td><span class="tag {{ $c->jenis === 'benefit' ? 'ok' : 'wait' }}">{{ ucfirst($c->jenis) }}</span></td>
                    <td class="text-end num fw-semibold">{{ $c->bobot }}</td>
                    <td>
                        <div class="num fw-bold mb-1">{{ number_format($percent, 2, ',', '.') }}%</div>
                        <div class="bar"><i style="width: {{ $percent }}%"></i></div>
                    </td>
                    @if($manage)
                        <td class="text-end">
                            <button type="button" class="btn btn-line btn-sm" data-bs-toggle="modal" data-bs-target="#editCriterion"
                                data-action="{{ route('criteria.update', $c->id_kriteria) }}"
                                data-record="{{ json_encode($c->only('nama_kriteria', 'bobot', 'jenis')) }}"><i class="bi bi-pencil"></i>Edit</button>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty">Belum ada data kriteria.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Skala poin C5: Prestasi Tambahan Eksternal</h2></div>
    <div class="table-responsive">
        <table class="table">
            <tbody>
            @foreach($tingkat as $t)
                <tr><td style="width:70px"><span class="point">{{ $t->poin }}</span></td><td>{{ $t->nama_tingkat }} @if($t->poin === 1)<span class="text-muted">(otomatis dari sistem)</span>@endif</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

@if($manage)
<div class="modal fade" id="editCriterion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST">
            @csrf @method('PUT')
            <input type="hidden" name="_modal" value="editCriterion"><input type="hidden" name="_action">
            <div class="modal-header"><h5 class="modal-title">Edit kriteria</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label" for="cr-name">Nama kriteria</label><input id="cr-name" name="nama_kriteria" class="form-control" required></div>
                <div class="row g-3">
                    <div class="col-6"><label class="form-label" for="cr-weight">Bobot</label><input id="cr-weight" type="number" step="any" min="0.01" max="100" name="bobot" class="form-control" required></div>
                    <div class="col-6"><label class="form-label" for="cr-type">Jenis</label><select id="cr-type" name="jenis" class="form-select"><option value="benefit">Benefit</option><option value="cost">Cost</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-line" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan perubahan</button></div>
        </form>
    </div></div>
</div>
@endif
@endsection
