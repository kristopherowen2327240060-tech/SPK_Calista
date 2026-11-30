@extends('layouts.app')
@section('title', $achievement->exists ? 'Edit Bukti' : 'Kirim Bukti')

@section('content')
@php
    $types = ['sertifikat' => ['bi-patch-check', 'Sertifikat'], 'foto' => ['bi-image', 'Foto'], 'video' => ['bi-camera-video', 'Video']];
    $currentType = old('jenis_bukti', $achievement->berkasTerakhir?->jenis_bukti ?? 'sertifikat');
@endphp
<div class="page-head">
    <div>
        <h1>{{ $achievement->exists ? 'Edit bukti prestasi' : 'Kirim bukti prestasi' }}</h1>
        <p>Pilih tingkat yang sesuai dengan bukti. Admin dapat menolak bila tidak cocok.</p>
    </div>
</div>

@if($achievement->status === 'ditolak' && $achievement->hasil()?->catatan)
    <div class="note red mb-3 form-narrow"><b>Catatan admin:</b> {{ $achievement->hasil()?->catatan }}</div>
@endif

<form class="form-narrow" id="evidenceForm" method="POST" enctype="multipart/form-data"
    action="{{ $achievement->exists ? route('achievements.update', $achievement) : route('achievements.store') }}">
    @csrf @if($achievement->exists) @method('PUT') @endif
    <div class="panel">
        <div class="panel-body d-grid gap-4">
            <div>
                <label class="form-label" for="event_name">Nama acara</label>
                <input id="event_name" name="nama_acara" class="form-control" value="{{ old('nama_acara', $achievement->nama_acara) }}" placeholder="Contoh: Festival Drum Sumatera Selatan" required>
            </div>
            <div class="row g-3">
                <div class="col-sm-7"><label class="form-label" for="organizer">Penyelenggara <span class="text-muted fw-normal">(opsional)</span></label><input id="organizer" name="penyelenggara" class="form-control" value="{{ old('penyelenggara', $achievement->penyelenggara) }}"></div>
                <div class="col-sm-5"><label class="form-label" for="event_date">Tanggal acara</label><input id="event_date" type="date" name="tanggal_acara" class="form-control" max="{{ now()->toDateString() }}" value="{{ old('tanggal_acara', $achievement->tanggal_acara?->toDateString()) }}" required></div>
            </div>

            <fieldset>
                <legend class="form-label fs-6">Tingkat keikutsertaan</legend>
                <div class="choice">
                    @foreach($levels as $level)
                        <label><input type="radio" name="id_tingkat" value="{{ $level->id_tingkat }}" required @checked((int) old('id_tingkat', $achievement->id_tingkat) === $level->id_tingkat)><span>{{ $level->nama_tingkat }}</span><span class="tag pts">{{ $level->poin }} poin</span></label>
                    @endforeach
                </div>
                <div class="form-text">Tidak punya prestasi eksternal? Tidak perlu mengirim apa pun, sistem otomatis memberi 1 poin.</div>
            </fieldset>

            <fieldset>
                <legend class="form-label fs-6">Jenis bukti</legend>
                <div class="choice three">
                    @foreach($types as $key => [$icon, $label])
                        <label><input type="radio" name="jenis_bukti" value="{{ $key }}" required data-accept="{{ collect(explode(',', \App\Models\Prestasi::JENIS_BUKTI[$key]))->map(fn ($e) => ".$e")->join(',') }}" @checked($currentType === $key)><i class="bi {{ $icon }}"></i>{{ $label }}</label>
                    @endforeach
                </div>
            </fieldset>

            <div>
                <span class="form-label d-block">Berkas bukti</span>
                <label class="drop" id="drop">
                    <input type="file" name="file" id="file" class="visually-hidden" @required(! $achievement->exists)>
                    <i class="bi bi-cloud-arrow-up"></i>
                    <div class="fw-semibold" id="fileLabel">{{ $achievement->exists ? $achievement->berkasTerakhir->nama_berkas : 'Pilih berkas atau tarik ke sini' }}</div>
                    <div class="text-muted small" id="fileHint"></div>
                </label>
                @if($achievement->exists)<div class="form-text">Biarkan jika berkas tidak diganti.</div>@endif
                <div class="text-danger small mt-1" id="fileError" role="alert"></div>
            </div>

            <div>
                <label class="form-label" for="description">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                <textarea id="description" name="keterangan" rows="3" class="form-control" maxlength="1000">{{ old('keterangan', $achievement->keterangan) }}</textarea>
            </div>
        </div>
        <div class="panel-foot">
            <a href="{{ route('achievements.mine') }}" class="btn btn-line">Kembali</a>
            <button class="btn btn-primary" id="send">{{ $achievement->exists ? 'Simpan dan kirim ulang' : 'Kirim bukti' }}</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const maxMb = {{ \App\Models\Prestasi::MAKS_MB }};
    const savedType = @json($achievement->berkasTerakhir?->jenis_bukti);
    const file = document.getElementById('file'), drop = document.getElementById('drop'), error = document.getElementById('fileError');
    const label = document.getElementById('fileLabel'), hint = document.getElementById('fileHint'), initial = label.textContent;
    const types = [...document.querySelectorAll('[name="jenis_bukti"]')];
    const accepted = () => types.find(t => t.checked).dataset.accept;

    function check() {
        const picked = file.files[0];
        label.textContent = picked ? picked.name : initial;
        let message = '';
        if (picked) {
            const ext = '.' + picked.name.split('.').pop().toLowerCase();
            if (!accepted().split(',').includes(ext)) message = 'Format berkas tidak sesuai dengan jenis bukti yang dipilih.';
            else if (picked.size > maxMb * 1024 * 1024) message = `Ukuran berkas melebihi ${maxMb} MB.`;
        }
        error.textContent = message;
        return !message;
    }
    function syncType() {
        const type = types.find(t => t.checked);
        file.accept = accepted();
        file.required = !savedType || type.value !== savedType;
        hint.textContent = `${accepted().replaceAll('.', '').replaceAll(',', ', ').toUpperCase()}, maksimal ${maxMb} MB`;
        check();
    }
    types.forEach(t => t.addEventListener('change', syncType));
    file.addEventListener('change', check);
    ['dragover', 'dragleave', 'drop'].forEach(name => drop.addEventListener(name, event => {
        event.preventDefault();
        drop.classList.toggle('over', name === 'dragover');
        if (name === 'drop' && event.dataTransfer.files.length) { file.files = event.dataTransfer.files; check(); }
    }));
    document.getElementById('evidenceForm').addEventListener('submit', event => {
        if (!check()) { event.preventDefault(); event.stopImmediatePropagation(); delete event.target.dataset.sent; return; }
        const button = document.getElementById('send');
        button.disabled = true;
        button.textContent = 'Mengunggah...';
    });
    syncType();
})();
</script>
@endpush
