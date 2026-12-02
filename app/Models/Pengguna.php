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

    /** Hanya email dengan domain ini yang boleh dipakai dan boleh login. */
    public const DOMAIN_EMAIL = 'calistamusic.co';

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

    /** Email berakhiran @calistamusic.co (huruf besar/kecil tidak dibedakan). */
    public static function emailDiizinkan(?string $email): bool
    {
        return str_ends_with(mb_strtolower(trim((string) $email)), '@'.self::DOMAIN_EMAIL);
    }

    /** Aturan validasi email akun. */
    public static function aturanEmail(): array
    {
        return ['required', 'email', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
            if (! self::emailDiizinkan($value)) {
                $fail('Email harus menggunakan domain @'.self::DOMAIN_EMAIL.'.');
            }
        }];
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

    /**
     * Role yang boleh diberikan akun ini saat membuat/mengedit akun.
     * Pemilik boleh semua; admin tidak boleh membuat atau menjadikan akun sebagai pemilik.
     */
    public function peranYangBolehDiberikan(): array
    {
        $semua = ['admin', 'pemilik', 'guru', 'murid'];

        return $this->namaPeran() === 'pemilik' ? $semua : array_values(array_diff($semua, ['pemilik']));
    }

    /** Admin tidak boleh mengubah akun pemilik (nama, email, kata sandi, status), agar tidak bisa masuk sebagai pemilik. */
    public function bolehKelolaAkun(Pengguna $target): bool
    {
        return $this->namaPeran() === 'pemilik' || ($this->canManage() && $target->namaPeran() !== 'pemilik');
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
