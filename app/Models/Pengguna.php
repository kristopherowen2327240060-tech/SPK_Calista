<?php

namespace App\Models;

use Database\Factories\PenggunaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

class Pengguna extends Authenticatable
{
    /** @use HasFactory<PenggunaFactory> */
    use HasFactory;

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    /** Nama kolom kata sandi untuk sistem login Laravel. */
    protected $authPasswordName = 'kata_sandi';

    /** Fitur "ingat saya" tidak dipakai. */
    protected $rememberTokenName = '';

    protected $with = ['peran'];

    protected $fillable = ['id_peran', 'id_murid', 'nama', 'email', 'kata_sandi', 'waktu_ganti_sandi', 'status_aktif'];

    protected $attributes = ['status_aktif' => true];

    protected $hidden = ['kata_sandi'];

    protected function casts(): array
    {
        return [
            'kata_sandi' => 'hashed',
            'status_aktif' => 'boolean',
            'waktu_ganti_sandi' => 'datetime',
        ];
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(Peran::class, 'id_peran');
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'id_murid');
    }

    public function namaPeran(): string
    {
        return $this->peran->nama_peran;
    }

    public function isAdmin(): bool
    {
        return $this->namaPeran() === 'admin';
    }

    /** Admin dan pemilik boleh mengelola data. */
    public function canManage(): bool
    {
        return in_array($this->namaPeran(), ['admin', 'pemilik'], true);
    }

    /** Masih memakai kata sandi yang dibuatkan admin. */
    public function usesInitialPassword(): bool
    {
        return ! $this->isAdmin() && $this->waktu_ganti_sandi === null;
    }

    /** Mengakhiri sesi login akun ini (kecuali sesi yang disebutkan). */
    public function endSessions(?string $exceptId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table'))->where('user_id', $this->id_pengguna)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->delete();
    }

    /** Halaman awal sesuai peran. */
    public function homeUrl(): string
    {
        return match ($this->namaPeran()) {
            'murid' => route('student.grades'),
            'guru' => route('evaluations.c3.create'),
            default => route('dashboard'),
        };
    }
}
