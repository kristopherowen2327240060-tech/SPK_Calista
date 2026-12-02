@extends('layouts.app')
@section('title', 'Data Murid')

@section('content')
@php($manage = auth()->user()->canManage())
<div class="page-head">
    <div>
        <h1>Data murid</h1>
        <p>Murid yang tidak les lagi diubah statusnya menjadi inactive. Datanya tetap tersimpan, tetapi tidak ikut perankingan.</p>
    </div>
    @if($manage)
        <div class="actions"><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudent"><i class="bi bi-plus-lg"></i>Tambah murid</button></div>
    @endif
</div>

<div class="filters">
    <div class="chips" aria-label="Filter status">
        @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'Semua'] as $key => $label)
            <a class="chip {{ $status === $key ? 'on' : '' }}" href="{{ route('students.index', array_filter(['status' => $key, 'instrumen' => $instrument])) }}">{{ $label }} <span class="num">{{ $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0) }}</span></a>
        @endforeach
    </div>
    <form method="GET" action="{{ route('students.index') }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <select name="instrumen" class="form-select" aria-label="Filter instrumen" onchange="this.form.submit()">
            <option value="">Semua instrumen</option>
            @foreach($instruments as $inst)
                <option value="{{ $inst->id_instrumen }}" @selected((string) $instrument === (string) $inst->id_instrumen)>{{ $inst->nama_instrumen }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Kode</th><th>Nama murid</th><th>Instrumen</th><th>Akun login</th><th>Status</th>@if($manage)<th></th>@endif</tr></thead>
            <tbody>
            @forelse($students as $student)
                <tr class="{{ $student->isActive() ? '' : 'inactive-row' }}">
                    <td class="code">{{ $student->kode_murid }}</td>
                    <td class="fw-semibold">{{ $student->nama_murid }}</td>
                    <td><span class="tag">{{ $student->instrumen->nama_instrumen }}</span></td>
                    <td class="text-muted">{{ $student->pengguna?->email ?? 'Belum ada' }}</td>
                    <td><span class="tag dot {{ $student->isActive() ? 'ok' : '' }}">{{ ucfirst($student->status) }}</span></td>
                    @if($manage)
                        <td class="text-end">
                            <button type="button" class="btn btn-line btn-sm" data-bs-toggle="modal" data-bs-target="#editStudent"
                                data-action="{{ route('students.update', $student->id_murid) }}"
                                data-record="{{ json_encode($student->only('kode_murid', 'nama_murid', 'id_instrumen', 'status')) }}"><i class="bi bi-pencil"></i>Edit</button>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty"><i class="bi bi-people"></i><b>Tidak ada murid</b>Tidak ada data untuk filter ini.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($manage)
@foreach(['addStudent', 'editStudent'] as $modal)
@php($isEdit = $modal === 'editStudent')
<div class="modal fade" id="{{ $modal }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ $isEdit ? '' : route('students.store') }}">
            @csrf @if($isEdit) @method('PUT') @endif
            <input type="hidden" name="_modal" value="{{ $modal }}"><input type="hidden" name="_action">
            <div class="modal-header"><h5 class="modal-title">{{ $isEdit ? 'Edit data murid' : 'Tambah murid' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label" for="{{ $modal }}-name">Nama lengkap</label><input id="{{ $modal }}-name" name="nama_murid" class="form-control" required></div>
                <div class="mb-3">
                    <label class="form-label" for="{{ $modal }}-inst">Instrumen</label>
                    <select id="{{ $modal }}-inst" name="id_instrumen" class="form-select" data-kode-inst required>
                        <option value="">Pilih instrumen</option>
                        @foreach($instruments as $inst)<option value="{{ $inst->id_instrumen }}">{{ $inst->nama_instrumen }} ({{ $inst->kode_instrumen }})</option>@endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="{{ $modal }}-code">Kode murid</label>
                    <input id="{{ $modal }}-code" name="kode_murid" class="form-control bg-light" data-kode readonly tabindex="-1" placeholder="Otomatis setelah instrumen dipilih">
                    <div class="form-text">{{ $isEdit ? 'Kode tetap, kecuali instrumen diganti: kode berganti ke nomor berikutnya instrumen baru.' : 'Dibuat otomatis dari instrumen, misalnya Piano menjadi P01, P02, dan seterusnya.' }}</div>
                </div>
                @if($isEdit)
                    <div>
                        <label class="form-label" for="{{ $modal }}-status">Status</label>
                        <select id="{{ $modal }}-status" name="status" class="form-select">
                            <option value="active">Active (masih les)</option>
                            <option value="inactive">Inactive (tidak les lagi)</option>
                        </select>
                        <div class="form-text">Murid inactive tidak ikut perankingan dan tidak dapat mengirim bukti.</div>
                    </div>
                @endif
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-line" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Tambah murid' }}</button></div>
        </form>
    </div></div>
</div>
@endforeach
@endif
@endsection

@if($manage)
@push('scripts')
<script>
    // Pratinjau kode murid otomatis. Kode sebenarnya tetap dibuat server saat disimpan.
    (() => {
        const berikut = @json($kodeBerikutnya);
        document.querySelectorAll('[data-kode-inst]').forEach(select => {
            const form = select.form, kode = form.querySelector('[data-kode]');
            const perbarui = () => {
                kode.value = form.dataset.inst && select.value === form.dataset.inst
                    ? form.dataset.kode
                    : (berikut[select.value] || '');
            };
            select.addEventListener('change', perbarui);
            perbarui();
        });
        // Modal edit: ingat instrumen dan kode asli murid yang dipilih
        document.querySelectorAll('[data-record]').forEach(button => button.addEventListener('click', () => {
            const record = JSON.parse(button.dataset.record);
            const form = document.querySelector(button.dataset.bsTarget).querySelector('form');
            form.dataset.inst = String(record.id_instrumen);
            form.dataset.kode = record.kode_murid;
            form.querySelector('[data-kode-inst]').dispatchEvent(new Event('change'));
        }));
    })();
</script>
@endpush
@endif
