@extends('layouts.app')
@section('title', 'Periode Ujian')

@php($bulan = collect(range(1, 12))->mapWithKeys(fn ($b) => [$b => \Illuminate\Support\Carbon::create(2000, $b, 1)->locale('id')->translatedFormat('F')]))

@section('content')
<div class="page-head">
    <div>
        <h1>Periode ujian</h1>
        <p>Calista Music mengadakan ujian dua kali setahun. Nilai hanya bisa diisi pada periode yang sedang berjalan; periode yang sudah ditutup menjadi transkrip dan tidak bisa diubah.</p>
    </div>
</div>

{{-- Pengajuan membuka kembali periode yang menunggu keputusan pemilik --}}
@if($pengajuanMenunggu)
    <div class="panel" style="border-color: var(--bs-warning, #e0a800)">
        <div class="panel-body">
            <div class="d-flex flex-wrap justify-content-between gap-3">
                <div>
                    <span class="tag wait mb-2"><i class="bi bi-hourglass-split"></i> Menunggu persetujuan pemilik</span>
                    <div class="fs-6"><b>{{ $pengajuanMenunggu->pengaju->nama }}</b> mengajukan membuka kembali <b>{{ $pengajuanMenunggu->periode->nama() }}</b>.</div>
                    <div class="text-muted small">Bila disetujui, {{ $aktif->nama() }} ditutup sementara. Diajukan {{ $pengajuanMenunggu->dibuat_pada->translatedFormat('d M Y, H:i') }}.</div>
                    <div class="note mt-2 py-2 small"><b>Alasan:</b> {{ $pengajuanMenunggu->alasan }}</div>
                </div>
                @if($isPemilik)
                    <form method="POST" action="{{ route('period-requests.decide', $pengajuanMenunggu) }}" style="min-width: 280px; max-width: 380px" class="flex-grow-1">
                        @csrf @method('PUT')
                        <label class="form-label small" for="catatan-pengajuan">Catatan (wajib bila ditolak)</label>
                        <textarea id="catatan-pengajuan" name="catatan" rows="2" maxlength="500" class="form-control mb-2">{{ old('catatan') }}</textarea>
                        <div class="d-flex gap-2 justify-content-end">
                            <button name="keputusan" value="ditolak" class="btn btn-line">Tolak</button>
                            <button name="keputusan" value="disetujui" class="btn btn-primary"
                                    onclick="return confirm('Buka kembali {{ $pengajuanMenunggu->periode->nama() }}?\n\n{{ $aktif->nama() }} akan ditutup sementara dan bisa dilanjutkan lagi nanti.')">Setujui</button>
                        </div>
                    </form>
                @elseif($pengajuanMenunggu->id_pengaju === auth()->id())
                    <form method="POST" action="{{ route('period-requests.cancel', $pengajuanMenunggu) }}" class="align-self-start">
                        @csrf @method('PUT')
                        <button class="btn btn-line btn-sm">Batalkan pengajuan</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        {{-- Tutup periode berjalan dan pindah ke periode berikutnya --}}
        <form class="panel" method="POST" action="{{ route('periods.store') }}"
              onsubmit="return confirm('Tutup {{ $aktif->nama() }} dan {{ $berikutnya ? 'lanjutkan '.$berikutnya->nama() : 'buka periode baru' }}?\n\nSemua nilai {{ $aktif->nama() }} akan dikunci.')">
            @csrf
            <div class="panel-head"><h2>{{ $berikutnya ? 'Lanjutkan periode berikutnya' : 'Buka periode baru' }}</h2></div>
            <div class="panel-body">
                <p class="text-muted">Periode berjalan: <b>{{ $aktif->nama() }}</b>. Saat periode {{ $berikutnya ? 'berikutnya dilanjutkan' : 'baru dibuka' }}:</p>
                <ul class="text-muted small ps-3">
                    <li>Nilai C1 sampai C5 dan bobot kriteria {{ $aktif->nama() }} dikunci dan tetap bisa dilihat di Nilai Evaluasi, Perankingan, Laporan, dan transkrip murid.</li>
                    @if($berikutnya)
                        <li>{{ $berikutnya->nama() }} sudah pernah dibuka sebelumnya. Nilai yang sudah ada di periode itu dipakai lagi dan bisa dilanjutkan.</li>
                    @else
                        <li>Periode baru dimulai dengan nilai kosong. Admin mengisi C1, C2, C4; guru mengisi C3; C5 mulai dari 1 sampai ada bukti baru yang disetujui.</li>
                    @endif
                    <li>Membuka kembali periode yang sudah ditutup harus disetujui pemilik.</li>
                </ul>
                @if($menunggu)
                    <div class="note red small mb-3"><i class="bi bi-exclamation-triangle me-1"></i>Masih ada <b>{{ $menunggu }} bukti prestasi</b> yang menunggu pemeriksaan di {{ $aktif->nama() }}. Setelah periode ditutup, bukti tersebut tidak bisa diperiksa lagi.</div>
                @endif
                @if($berikutnya)
                    <div class="note small"><i class="bi bi-arrow-right-circle me-1"></i>Periode berikutnya: <b>{{ $berikutnya->nama() }}</b></div>
                @else
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label" for="bulan">Bulan ujian</label>
                            <select id="bulan" name="bulan" class="form-select" required>
                                @foreach($bulan as $b => $nama)<option value="{{ $b }}" @selected((int) old('bulan', $saranBulan) === $b)>{{ $nama }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label" for="tahun">Tahun</label>
                            <input id="tahun" type="number" name="tahun" class="form-control" min="2000" max="2100" value="{{ old('tahun', $saranTahun) }}" required>
                        </div>
                    </div>
                @endif
            </div>
            <div class="panel-foot justify-content-end">
                <button class="btn btn-primary"><i class="bi bi-calendar-plus"></i>{{ $berikutnya ? 'Tutup periode & lanjutkan' : 'Tutup periode & buka baru' }}</button>
            </div>
        </form>

        {{-- Buka kembali periode sebelumnya (perlu persetujuan pemilik) --}}
        @if($sebelumnya && ! $pengajuanMenunggu)
            <form class="panel" method="POST" action="{{ route('periods.reopen', $sebelumnya) }}"
                  @if($isPemilik) onsubmit="return confirm('Buka kembali {{ $sebelumnya->nama() }}?\n\n{{ $aktif->nama() }} akan ditutup sementara.')" @endif>
                @csrf
                <div class="panel-head"><h2>Buka kembali {{ $sebelumnya->nama() }}</h2></div>
                <div class="panel-body">
                    <p class="text-muted small mb-2">
                        Gunakan bila periode ditutup terlalu cepat atau ada nilai yang salah tempat. {{ $aktif->nama() }} akan ditutup sementara.
                        {{ $isPemilik ? 'Sebagai pemilik, periode langsung dibuka kembali.' : 'Periode baru dibuka setelah pemilik menyetujui pengajuan ini.' }}
                    </p>
                    <label class="form-label" for="alasan">Alasan</label>
                    <textarea id="alasan" name="alasan" rows="2" maxlength="500" class="form-control @error('alasan') is-invalid @enderror" required placeholder="Contoh: nilai C2 Juni belum selesai diinput">{{ old('alasan') }}</textarea>
                    @error('alasan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="panel-foot justify-content-end">
                    <button class="btn btn-line"><i class="bi bi-unlock"></i>{{ $isPemilik ? 'Buka kembali' : 'Ajukan ke pemilik' }}</button>
                </div>
            </form>
        @endif
    </div>

    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-head"><h2>Riwayat periode</h2><span class="text-muted">{{ $periods->count() }} periode</span></div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Periode</th><th>Status</th><th class="text-end">Murid dinilai</th><th class="text-end">Bukti C5</th><th></th></tr></thead>
                    <tbody>
                    @foreach($periods as $p)
                        <tr>
                            <td>
                                <b>{{ $p->nama() }}</b>
                                @if($p->ditutup_pada)<div class="small text-muted">Ditutup {{ $p->ditutup_pada->translatedFormat('d M Y') }}</div>@endif
                            </td>
                            <td>
                                @if($p->isAktif())<span class="tag dot ok">Berjalan</span>
                                @else<span class="tag"><i class="bi bi-lock"></i> Ditutup</span>@endif
                            </td>
                            <td class="text-end num">{{ $p->jumlah_murid }}</td>
                            <td class="text-end num">{{ $p->prestasi_count }}</td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-line btn-sm" href="{{ route('evaluations.index', ['periode' => $p->id_periode]) }}">Nilai</a>
                                <a class="btn btn-line btn-sm" href="{{ route('spk.calculate', ['periode' => $p->id_periode]) }}">Peringkat</a>
                                <button type="button" class="btn btn-line btn-sm" data-bs-toggle="collapse" data-bs-target="#ubah-{{ $p->id_periode }}" aria-expanded="false" title="Perbaiki bulan/tahun"><i class="bi bi-pencil"></i></button>
                            </td>
                        </tr>
                        <tr class="collapse" id="ubah-{{ $p->id_periode }}">
                            <td colspan="5">
                                <form method="POST" action="{{ route('periods.update', $p) }}" class="d-flex flex-wrap align-items-end gap-2">
                                    @csrf @method('PUT')
                                    <div><label class="form-label small" for="bulan-{{ $p->id_periode }}">Bulan</label>
                                        <select id="bulan-{{ $p->id_periode }}" name="bulan" class="form-select form-select-sm">
                                            @foreach($bulan as $b => $nama)<option value="{{ $b }}" @selected($p->bulan === $b)>{{ $nama }}</option>@endforeach
                                        </select></div>
                                    <div><label class="form-label small" for="tahun-{{ $p->id_periode }}">Tahun</label>
                                        <input id="tahun-{{ $p->id_periode }}" type="number" name="tahun" min="2000" max="2100" value="{{ $p->tahun }}" class="form-control form-control-sm" style="width:6.5rem"></div>
                                    <button class="btn btn-primary btn-sm">Simpan</button>
                                    <span class="small text-muted">Hanya mengganti nama periode; nilai di dalamnya tidak berubah.</span>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($riwayatPengajuan->isNotEmpty())
            <div class="panel">
                <div class="panel-head"><h2>Riwayat pengajuan buka kembali</h2></div>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Periode</th><th>Diajukan</th><th>Alasan</th><th>Keputusan</th></tr></thead>
                        <tbody>
                        @foreach($riwayatPengajuan as $r)
                            <tr>
                                <td class="text-nowrap"><b>{{ $r->periode->nama() }}</b></td>
                                <td class="small">{{ $r->pengaju->nama }}<div class="text-muted">{{ $r->dibuat_pada->translatedFormat('d M Y, H:i') }}</div></td>
                                <td class="small" style="min-width: 180px">{{ $r->alasan }}</td>
                                <td class="small">
                                    <span class="tag {{ ['menunggu' => 'wait', 'disetujui' => 'ok', 'ditolak' => 'no'][$r->status] ?? '' }}">{{ $r->labelStatus() }}</span>
                                    @if($r->pemeriksa)<div class="text-muted mt-1">oleh {{ $r->pemeriksa->nama }}</div>@endif
                                    @if($r->catatan)<div class="text-muted">{{ $r->catatan }}</div>@endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
