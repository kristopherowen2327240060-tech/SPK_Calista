<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penilaian extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'penilaian';

    protected $primaryKey = 'id_penilaian';

    protected $guarded = ['id_penilaian'];

    /** Predikat skala penilaian 1-5. */
    public const PREDIKAT = [1 => 'Sangat kurang', 2 => 'Kurang', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat baik'];

    protected static function booted(): void
    {
        // Nilai baru otomatis masuk ke periode yang sedang aktif
        static::creating(function (Penilaian $p) {
            $p->id_periode ??= PeriodeUjian::aktif()->id_periode;
        });
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeUjian::class, 'id_periode');
    }

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'id_murid');
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'id_kriteria');
    }

    public function nilaiIndikator(): HasMany
    {
        return $this->hasMany(NilaiIndikatorC3::class, 'id_penilaian');
    }
}
