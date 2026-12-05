<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Periode ujian (misalnya Juni dan Desember). Hanya satu periode yang aktif dan bisa diisi nilainya;
 * periode yang sudah ditutup hanya bisa dilihat sebagai transkrip/arsip.
 */
class PeriodeUjian extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'periode_ujian';

    protected $primaryKey = 'id_periode';

    protected $guarded = ['id_periode'];

    protected $attributes = ['status' => 'aktif'];

    protected $casts = ['ditutup_pada' => 'datetime', 'bulan' => 'integer', 'tahun' => 'integer'];

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_periode');
    }

    public function prestasi(): HasMany
    {
        return $this->hasMany(Prestasi::class, 'id_periode');
    }

    public function bobot(): HasMany
    {
        return $this->hasMany(BobotPeriode::class, 'id_periode');
    }

    public function scopeTerbaru(Builder $query): void
    {
        $query->orderByDesc('tahun')->orderByDesc('bulan');
    }

    /** Periode yang sedang berjalan (selalu ada tepat satu). */
    public static function aktif(): self
    {
        return static::where('status', 'aktif')->firstOrFail();
    }

    /** Periode dari ?periode=id, atau periode aktif bila tidak dipilih. */
    public static function dariRequest(Request $request): self
    {
        $id = $request->query('periode');

        return $id ? static::findOrFail($id) : static::aktif();
    }

    /** Semua periode, terbaru di atas, untuk pilihan di halaman. */
    public static function daftar(): Collection
    {
        return static::terbaru()->get();
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    public function nama(): string
    {
        return 'Ujian '.Carbon::create($this->tahun, $this->bulan, 1)->locale('id')->translatedFormat('F Y');
    }

    /** Urutan waktu, untuk memastikan periode baru selalu setelah periode sebelumnya. */
    public function urutan(): int
    {
        return $this->tahun * 12 + $this->bulan;
    }

    /** Periode tepat sebelum periode ini (yang bisa diajukan untuk dibuka kembali). */
    public function sebelumnya(): ?self
    {
        return static::all()->filter(fn ($p) => $p->urutan() < $this->urutan())->sortByDesc(fn ($p) => $p->urutan())->first();
    }

    /** Periode tepat setelah periode ini, bila sudah pernah dibuat. */
    public function berikutnya(): ?self
    {
        return static::all()->filter(fn ($p) => $p->urutan() > $this->urutan())->sortBy(fn ($p) => $p->urutan())->first();
    }

    /**
     * Menjadikan periode ini satu-satunya periode aktif (dipanggil di dalam transaksi).
     * Bobot kriteria saat ini dibekukan ke periode yang ditutup; bila periode ini pernah ditutup,
     * bobot yang dulu dibekukan dikembalikan ke tabel kriteria. C5 murid aktif disesuaikan dengan bukti di periode ini.
     */
    public function jadikanAktif(): void
    {
        $lama = static::where('status', 'aktif')->whereKeyNot($this->id_periode)->lockForUpdate()->first();

        if ($lama) {
            foreach (Kriteria::all() as $k) {
                $lama->bobot()->updateOrCreate(['id_kriteria' => $k->id_kriteria], ['bobot' => $k->bobot, 'jenis' => $k->jenis]);
            }
            $lama->update(['status' => 'ditutup', 'ditutup_pada' => now()]);
            // Hasil periode lama sudah final: kabari murid berprestasi
            Notifikasi::kirimUntukPeriode($lama);
        }

        foreach ($this->bobot()->get() as $b) {
            Kriteria::whereKey($b->id_kriteria)->update(['bobot' => $b->bobot, 'jenis' => $b->jenis]);
        }
        $this->bobot()->delete();
        $this->update(['status' => 'aktif', 'ditutup_pada' => null]);
        // Dibuka kembali: hasil belum final, notifikasinya ditarik sampai periode ini ditutup lagi
        Notifikasi::kirimUntukPeriode($this);

        Murid::active()->get()->each->syncC5($this);
    }

    /**
     * Kriteria dengan bobot yang berlaku di periode ini.
     * Periode aktif memakai bobot saat ini; periode yang ditutup memakai bobot yang dibekukan saat penutupan.
     */
    public function kriteria(): Collection
    {
        $kriteria = Kriteria::orderBy('kode_kriteria')->get();
        if ($this->isAktif()) {
            return $kriteria;
        }

        $beku = $this->bobot()->get()->keyBy('id_kriteria');

        return $kriteria->each(function (Kriteria $k) use ($beku) {
            if ($b = $beku->get($k->id_kriteria)) {
                $k->bobot = $b->bobot;
                $k->jenis = $b->jenis;
            }
        });
    }
}
