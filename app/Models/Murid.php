<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Murid extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'murid';

    protected $primaryKey = 'id_murid';

    protected $guarded = ['id_murid'];

    protected $attributes = ['status' => 'active'];

    protected static function booted(): void
    {
        // Murid baru langsung memiliki poin C5 = 1 sampai ada bukti yang disetujui.
        static::created(fn (Murid $murid) => $murid->syncC5());
    }

    public function instrumen(): BelongsTo
    {
        return $this->belongsTo(Instrumen::class, 'id_instrumen');
    }

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_murid');
    }

    public function prestasi(): HasMany
    {
        return $this->hasMany(Prestasi::class, 'id_murid');
    }

    public function pengguna(): HasOne
    {
        return $this->hasOne(Pengguna::class, 'id_murid');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Nilai C5 = poin tertinggi dari bukti yang disetujui; tanpa bukti = 1. */
    public function syncC5(): void
    {
        $kriteria = Kriteria::where('kode_kriteria', 'C5')->first();
        if (! $kriteria) {
            return;
        }

        $nilai = $this->prestasi()->where('status', 'disetujui')->with('verifikasiTerakhir.tingkat')->get()
            ->max(fn (Prestasi $p) => $p->poin()) ?? 1;

        Penilaian::updateOrCreate(
            ['id_murid' => $this->id_murid, 'id_kriteria' => $kriteria->id_kriteria],
            ['nilai' => $nilai],
        );
    }
}
