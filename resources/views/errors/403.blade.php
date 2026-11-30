@extends('layouts.guest')
@section('title', 'Akses ditolak')

@section('content')
<h2>Akses ditolak</h2>
<p class="text-muted mb-4">{{ $exception->getMessage() ?: 'Anda tidak memiliki akses ke halaman ini.' }}</p>
<a href="{{ url('/') }}" class="btn btn-primary">Kembali ke halaman utama</a>
@endsection
