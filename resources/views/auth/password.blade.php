@extends('layouts.app')
@section('title', 'Ganti Kata Sandi')

@section('content')
<div class="page-head">
    <div>
        <h1>Ganti kata sandi</h1>
        <p>Gunakan kata sandi yang hanya Anda ketahui. Setelah diganti, perangkat lain yang memakai akun ini otomatis keluar.</p>
    </div>
</div>

<form class="panel" style="max-width: 520px" method="POST" action="{{ route('password.update') }}">
    @csrf @method('PUT')
    <div class="panel-body d-grid gap-3">
        <div>
            <label class="form-label" for="current_password">Kata sandi saat ini</label>
            <input id="current_password" type="password" name="current_password" class="form-control" autocomplete="current-password" required>
        </div>
        <div>
            <label class="form-label" for="password">Kata sandi baru</label>
            <input id="password" type="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
            <div class="form-text">Minimal 8 karakter dan berbeda dari kata sandi saat ini.</div>
        </div>
        <div>
            <label class="form-label" for="password_confirmation">Ulangi kata sandi baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" minlength="8" autocomplete="new-password" required>
        </div>
        <label class="d-flex align-items-center gap-2"><input type="checkbox" class="form-check-input m-0" id="showPassword">Tampilkan kata sandi</label>
    </div>
    <div class="panel-foot">
        <a href="{{ auth()->user()->homeUrl() }}" class="btn btn-line">Kembali</a>
        <button class="btn btn-primary">Simpan kata sandi</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    document.getElementById('showPassword').addEventListener('change', event => {
        ['current_password', 'password', 'password_confirmation'].forEach(id => {
            document.getElementById(id).type = event.target.checked ? 'text' : 'password';
        });
    });
</script>
@endpush
