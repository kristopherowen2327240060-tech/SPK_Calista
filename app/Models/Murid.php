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
        // Kode murid otomatis dari kode instrumen: Piano -> P01, P02, ... Drum -> D01, ...
        static::creating(function (Murid $murid) {
            if (blank($murid->kode_murid)) {
                $murid->kode_murid = static::kodeBerikutnya((int) $murid->id_instrumen);
            }
        });
        // Pindah instrumen: kode ikut berganti ke urutan instrumen yang baru
        static::updating(function (Murid $murid) {
            if ($murid->isDirty('id_instrumen') && ! $murid->isDirty('kode_murid')) {
                $murid->kode_murid = static::kodeBerikutnya((int) $murid->id_instrumen);
            }
        });

        // Murid baru langsung memiliki poin C5 = 1 sampai ada bukti yang disetujui.
        static::created(fn (Murid $murid) => $murid->syncC5());
    }

    /** Kode murid berikutnya untuk sebuah instrumen: nomor terbesar yang ada + 1, minimal 2 digit. */
    public static function kodeBerikutnya(int $idInstrumen): string
    {
        $awalan = Instrumen::findOrFail($idInstrumen)->kode_instrumen;
        $pola = '/^'.preg_quote($awalan, '/').'(\d+)$/';

        $terbesar = static::where('kode_murid', 'like', $awalan.'%')->pluck('kode_murid')
            ->map(fn ($kode) => preg_match($pola, $kode, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return $awalan.str_pad((string) ($terbesar + 1), 2, '0', STR_PAD_LEFT);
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

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_murid');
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

    /** Nilai pada satu periode ujian. */
    public function penilaianPeriode(PeriodeUjian $periode): HasMany
    {
        return $this->penilaian()->where('id_periode', $periode->id_periode);
    }

    /**
     * Nilai C5 periode = poin tertinggi dari bukti yang disetujui pada periode itu; tanpa bukti = 1.
     * Periode yang sudah ditutup tidak pernah diubah.
     */
    public function syncC5(?PeriodeUjian $periode = null): void
    {
        $periode ??= PeriodeUjian::aktif();
        $kriteria = Kriteria::where('kode_kriteria', 'C5')->first();
        if (! $kriteria || ! $periode->isAktif()) {
            return;
        }

        $nilai = $this->prestasi()->where('id_periode', $periode->id_periode)->where('status', 'disetujui')
            ->with('verifikasiTerakhir.tingkat')->get()
            ->max(fn (Prestasi $p) => $p->poin()) ?? 1;

        Penilaian::updateOrCreate(
            ['id_periode' => $periode->id_periode, 'id_murid' => $this->id_murid, 'id_kriteria' => $kriteria->id_kriteria],
            ['nilai' => $nilai],
        );
    }
}
