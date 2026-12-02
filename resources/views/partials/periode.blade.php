{{-- Pemilih periode ujian. Butuh: $periode, $daftarPeriode, $rute, opsional $params (parameter lain yang dipertahankan). --}}
<form method="GET" action="{{ route($rute) }}" class="no-print d-flex align-items-center gap-2">
    @foreach(array_filter($params ?? [], fn ($v) => $v !== null && $v !== '') as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <label for="pilih-periode" class="text-muted small text-nowrap"><i class="bi bi-calendar3"></i> Periode</label>
    <select id="pilih-periode" name="periode" class="form-select" onchange="this.form.submit()">
        @foreach($daftarPeriode as $p)
            <option value="{{ $p->id_periode }}" @selected($p->id_periode === $periode->id_periode)>{{ $p->nama() }}{{ $p->isAktif() ? ' (berjalan)' : ' (ditutup)' }}</option>
        @endforeach
    </select>
</form>
