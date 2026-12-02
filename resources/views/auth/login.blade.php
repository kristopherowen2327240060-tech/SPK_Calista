@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
<h2>Masuk</h2>
<p class="text-muted mb-4">Gunakan akun yang terdaftar di Calista Music.</p>

@include('partials.flash')

<form action="{{ route('login.post') }}" method="POST">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@calistamusic.co" required autofocus>
    </div>
    <div class="mb-4">
        <label for="password" class="form-label">Kata sandi</label>
        <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn btn-primary w-100 py-2">Masuk</button>
</form>

<p class="text-muted mt-4 mb-0">Belum punya akun atau lupa kata sandi? Hubungi admin Calista Music.</p>
@endsection
