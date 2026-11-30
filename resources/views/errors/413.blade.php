@extends('layouts.guest')
@section('title', 'Berkas terlalu besar')

@section('content')
<h2>Berkas terlalu besar</h2>
<p class="text-muted mb-4">Ukuran bukti maksimal {{ \App\Models\Prestasi::MAKS_MB }} MB. Silakan perkecil atau potong video, lalu coba lagi.</p>
<a href="{{ url('/spk/my-achievements/create') }}" class="btn btn-primary">Kembali ke formulir</a>
@endsection
