<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Prestasi extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'prestasi';

    protected $primaryKey = 'id_prestasi';

    protected $guarded = ['id_prestasi'];

    public const STATUS = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];

    /** Jenis bukti => ekstensi yang diterima. */
    public const JENIS_BUKTI = [
        'sertifikat' => 'pdf,jpg,jpeg,png,webp',
        'foto' => 'jpg,jpeg,png,webp',
        'video' => 'mp4,mov,webm',
    ];

    public const MAKS_MB = 35;

    protected $attributes = ['status' => 'menunggu'];

    protected $casts = ['tanggal_acara' => 'date'];

    protected static function booted(): void
    {
        // Bukti baru masuk ke periode yang sedang aktif dan hanya memengaruhi C5 periode itu
        static::creating(function (Prestasi $prestasi) {
            $prestasi->id_periode ??= PeriodeUjian::aktif()->id_periode;
        });
        static::saved(fn (Prestasi $prestasi) => $prestasi->murid->syncC5($prestasi->periode));
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeUjian::class, 'id_periode');
    }

    /** Bukti dari periode yang sudah ditutup tidak bisa diubah atau diperiksa lagi. */
    public function terkunci(): bool
    {
        return ! $this->periode->isAktif();
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'id_murid');
    }

    public function tingkat(): BelongsTo
    {
        return $this->belongsTo(TingkatPrestasi::class, 'id_tingkat');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(BerkasBukti::class, 'id_prestasi');
    }

    public function verifikasi(): HasMany
    {
        return $this->hasMany(VerifikasiPrestasi::class, 'id_prestasi');
    }

    /** Berkas yang berlaku adalah revisi terbaru; revisi lama tetap tersimpan. */
    public function berkasTerakhir(): HasOne
    {
        return $this->hasOne(BerkasBukti::class, 'id_prestasi')->latestOfMany('revisi');
    }

    public function verifikasiTerakhir(): HasOne
    {
        return $this->hasOne(VerifikasiPrestasi::class, 'id_prestasi')->latestOfMany('id_verifikasi');
    }

    /** Hasil pemeriksaan yang berlaku; kosong selama bukti (kembali) menunggu. */
    public function hasil(): ?VerifikasiPrestasi
    {
        return $this->status === 'menunggu' ? null : $this->verifikasiTerakhir;
    }

    /** Poin C5 dari bukti yang disetujui. */
    public function poin(): ?int
    {
        return $this->status === 'disetujui' ? $this->verifikasiTerakhir?->tingkat?->poin : null;
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status];
    }
}
