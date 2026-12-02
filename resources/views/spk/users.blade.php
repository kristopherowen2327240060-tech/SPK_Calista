@extends('layouts.app')
@section('title', 'Kelola Akun')

@section('content')
@php($roles = ['admin' => 'Admin', 'pemilik' => 'Pemilik', 'guru' => 'Guru', 'murid' => 'Murid'])
@php($me = auth()->user())
@php($pilihanRole = array_intersect_key($roles, array_flip($me->peranYangBolehDiberikan())))
<div class="page-head">
    <div>
        <h1>Kelola akun</h1>
        <p>{{ $me->namaPeran() === 'pemilik' ? 'Buatkan akun untuk admin, pemilik, guru, dan murid' : 'Buatkan akun untuk admin, guru, dan murid. Akun pemilik hanya dapat dibuat dan diubah oleh pemilik' }}; mereka dapat mengganti kata sandinya sendiri. Akun tidak dapat dihapus. Ubah status menjadi inactive untuk menutup akses masuk.</p>
    </div>
    <div class="actions"><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUser"><i class="bi bi-plus-lg"></i>Tambah akun</button></div>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Nama</th><th>Email</th><th>Hak akses</th><th>Data murid</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($users as $user)
                <tr class="{{ $user->status_aktif ? '' : 'inactive-row' }}">
                    <td><div class="d-flex align-items-center gap-2"><span class="avatar">{{ mb_strtoupper(mb_substr($user->nama, 0, 1)) }}</span><b>{{ $user->nama }}</b>@if($user->id_pengguna === auth()->id())<span class="text-muted small">(Anda)</span>@endif</div></td>
                    <td>{{ $user->email }}</td>
                    <td><span class="tag {{ ['admin' => 'teal', 'pemilik' => 'brass'][$user->namaPeran()] ?? '' }}">{{ $roles[$user->namaPeran()] ?? $user->namaPeran() }}</span></td>
                    <td>
                        @if($user->namaPeran() !== 'murid')<span class="text-muted">&ndash;</span>
                        @elseif($user->murid){{ $user->murid->kode_murid }} {{ $user->murid->nama_murid }}
                        @else<span class="tag wait">Belum dihubungkan</span>@endif
                    </td>
                    <td><span class="tag dot {{ $user->status_aktif ? 'ok' : '' }}">{{ $user->status_aktif ? 'Active' : 'Inactive' }}</span>@if($user->usesInitialPassword())<div class="small text-muted mt-1">Kata sandi awal</div>@endif</td>
                    <td class="text-end">
                        @if(! $me->bolehKelolaAkun($user))
                            <span class="text-muted small" title="Akun pemilik hanya dapat diubah oleh pemilik"><i class="bi bi-lock"></i> Dikelola pemilik</span>
                        @else
                        <button type="button" class="btn btn-line btn-sm" data-bs-toggle="modal" data-bs-target="#editUser"
                            data-action="{{ route('users.update', $user->id_pengguna) }}"
                            data-record="{{ json_encode(['nama' => $user->nama, 'email' => $user->email, 'role' => $user->namaPeran(), 'id_murid' => $user->id_murid, 'status_aktif' => (int) $user->status_aktif]) }}"><i class="bi bi-pencil"></i>Edit</button>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

@foreach(['addUser', 'editUser'] as $modal)
@php($isEdit = $modal === 'editUser')
<div class="modal fade" id="{{ $modal }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <form method="POST" action="{{ $isEdit ? '' : route('users.store') }}">
            @csrf @if($isEdit) @method('PUT') @endif
            <input type="hidden" name="_modal" value="{{ $modal }}"><input type="hidden" name="_action">
            <div class="modal-header"><h5 class="modal-title">{{ $isEdit ? 'Edit akun' : 'Tambah akun' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label" for="{{ $modal }}-name">Nama lengkap</label><input id="{{ $modal }}-name" name="nama" class="form-control" required></div>
                <div class="mb-3"><label class="form-label" for="{{ $modal }}-email">Email</label><input id="{{ $modal }}-email" type="email" name="email" class="form-control" autocomplete="off" placeholder="nama@calistamusic.co" required><div class="form-text">Wajib memakai email @calistamusic.co.</div></div>
                <div class="mb-3">
                    <label class="form-label" for="{{ $modal }}-role">Hak akses</label>
                    <select id="{{ $modal }}-role" name="role" class="form-select" data-role required>
                        <option value="">Pilih hak akses</option>
                        @foreach($pilihanRole as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-3" data-student hidden>
                    <label class="form-label" for="{{ $modal }}-student">Hubungkan ke data murid</label>
                    <select id="{{ $modal }}-student" name="id_murid" class="form-select">
                        <option value="">Belum dihubungkan</option>
                        @foreach($students as $s)<option value="{{ $s->id_murid }}">{{ $s->kode_murid }} - {{ $s->nama_murid }} ({{ $s->instrumen->nama_instrumen }})</option>@endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="{{ $modal }}-password">{{ $isEdit ? 'Kata sandi baru' : 'Kata sandi' }}</label>
                    <input id="{{ $modal }}-password" type="password" name="password" class="form-control" minlength="6" autocomplete="new-password" @required(! $isEdit)>
                    <div class="form-text">{{ $isEdit ? 'Isi hanya bila pengguna lupa kata sandi. Kosongkan jika tidak diubah.' : 'Kata sandi awal, minimal 6 karakter. Pengguna dapat menggantinya setelah masuk.' }}</div>
                </div>
                @if($isEdit)
                    <label class="form-label" for="{{ $modal }}-active">Status</label>
                    <select id="{{ $modal }}-active" name="status_aktif" class="form-select"><option value="1">Active</option><option value="0">Inactive (tidak bisa masuk)</option></select>
                @else
                    <input type="hidden" name="status_aktif" value="1">
                @endif
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-line" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">{{ $isEdit ? 'Simpan perubahan' : 'Tambah akun' }}</button></div>
        </form>
    </div></div>
</div>
@endforeach
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-role]').forEach(select => {
        const box = select.closest('form').querySelector('[data-student]');
        const sync = () => { box.hidden = select.value !== 'murid'; };
        select.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
