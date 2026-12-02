@extends('layouts.app')
@section('title', 'Periksa Bukti')

@section('content')
@php($url = route('achievements.file', $achievement))
<div class="page-head">
    <div>
        <h1>{{ $achievement->nama_acara }}</h1>
        <p>Dikirim oleh {{ $achievement->murid->nama_murid }} ({{ $achievement->murid->kode_murid }}, {{ $achievement->murid->instrumen->nama_instrumen }})</p>
    </div>
    <div class="actions"><a href="{{ route('achievements.index') }}" class="btn btn-line"><i class="bi bi-arrow-left"></i>Kembali</a></div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="evidence">
            @if($achievement->berkasTerakhir->isGambar())<img src="{{ $url }}" alt="Bukti {{ $achievement->nama_acara }}">
            @elseif($achievement->berkasTerakhir->isVideo())<video src="{{ $url }}" controls preload="metadata"></video>
            @else<iframe src="{{ $url }}" title="Bukti {{ $achievement->nama_acara }}"></iframe>@endif
        </div>
        <div class="d-flex justify-content-between gap-3 mt-2 small">
            <span class="text-muted text-break">{{ $achievement->berkasTerakhir->nama_berkas }}</span>
            <a href="{{ $url }}" target="_blank" class="text-nowrap">Buka di tab baru</a>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel">
            <div class="panel-head"><h2>Keterangan murid</h2><span class="tag dot {{ ['menunggu' => 'wait', 'disetujui' => 'ok', 'ditolak' => 'no'][$achievement->status] }}">{{ $achievement->labelStatus() }}</span></div>
            <div class="panel-body">
                <dl class="deflist">
                    <dt>Tingkat</dt><dd>{{ $achievement->tingkat->nama_tingkat }} ({{ $achievement->tingkat->poin }} poin)</dd>
                    <dt>Tanggal acara</dt><dd>{{ $achievement->tanggal_acara->translatedFormat('d F Y') }}</dd>
                    <dt>Penyelenggara</dt><dd>{{ $achievement->penyelenggara ?: '–' }}</dd>
                    <dt>Jenis bukti</dt><dd>{{ ucfirst($achievement->berkasTerakhir->jenis_bukti) }}</dd>
                    <dt>Dikirim</dt><dd>{{ $achievement->dibuat_pada->translatedFormat('d F Y, H:i') }}@if($achievement->berkasTerakhir->revisi > 1) (revisi ke-{{ $achievement->berkasTerakhir->revisi - 1 }})@endif</dd>
                    @if($achievement->keterangan)<dt>Keterangan</dt><dd class="fw-normal">{{ $achievement->keterangan }}</dd>@endif
                    @if($achievement->hasil())
                        <dt>Diperiksa</dt><dd>{{ $achievement->hasil()->pengguna->nama }}, {{ $achievement->hasil()->waktu_verifikasi?->translatedFormat('d F Y, H:i') }}</dd>
                        @if($achievement->poin())<dt>Hasil</dt><dd>{{ $achievement->hasil()->tingkat->nama_tingkat }} ({{ $achievement->poin() }} poin)</dd>@endif
                        @if($achievement->hasil()?->catatan && ! auth()->user()->isAdmin())<dt>Catatan</dt><dd class="fw-normal">{{ $achievement->hasil()?->catatan }}</dd>@endif
                    @endif
                </dl>
            </div>
        </div>

        @if(auth()->user()->isAdmin() && $achievement->terkunci())
            <div class="note"><i class="bi bi-lock me-2"></i>Bukti ini milik {{ $achievement->periode->nama() }} yang sudah ditutup, sehingga tidak dapat diperiksa lagi.</div>
        @elseif(auth()->user()->isAdmin())
            <form class="panel" method="POST" action="{{ route('achievements.verify', $achievement) }}">
                @csrf @method('PUT')
                <input type="hidden" name="revisi" value="{{ $achievement->berkasTerakhir->revisi }}">
                <div class="panel-head"><h2>{{ $achievement->status === 'menunggu' ? 'Hasil pemeriksaan' : 'Ubah hasil pemeriksaan' }}</h2></div>
                <div class="panel-body d-grid gap-3">
                    <div>
                        <label class="form-label" for="verified_level">Kategori yang sesuai</label>
                        <select id="verified_level" name="id_tingkat" class="form-select">
                            @foreach($levels as $level)
                                <option value="{{ $level->id_tingkat }}" @selected((int) old('id_tingkat', $achievement->hasil()?->id_tingkat ?? $achievement->id_tingkat) === $level->id_tingkat)>{{ $level->poin }} poin: {{ $level->nama_tingkat }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Terisi sesuai pilihan murid. Ubah bila bukti menunjukkan tingkat lain.</div>
                    </div>
                    <div>
                        <label class="form-label" for="admin_note">Catatan untuk murid</label>
                        <textarea id="admin_note" name="catatan" rows="3" maxlength="500" class="form-control">{{ old('catatan', $achievement->hasil()?->catatan) }}</textarea>
                        <div class="form-text">Wajib diisi bila bukti ditolak.</div>
                    </div>
                </div>
                <div class="panel-foot">
                    <button class="btn btn-reject" name="keputusan" value="ditolak" id="reject"><i class="bi bi-x-lg"></i>Tolak</button>
                    <button class="btn btn-primary" name="keputusan" value="disetujui" id="approve"><i class="bi bi-check-lg"></i>Setujui</button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    const note = document.getElementById('admin_note');
    document.getElementById('reject')?.addEventListener('click', () => { note.required = true; });
    document.getElementById('approve')?.addEventListener('click', () => { note.required = false; });
</script>
@endpush
