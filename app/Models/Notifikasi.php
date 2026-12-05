<?php

namespace App\Models;

use App\Services\SpkCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Notifikasi murid berprestasi. Dibuat saat periode ujian ditutup (hasil perankingan final)
 * untuk murid peringkat 1 di setiap instrumen, dan ditarik kembali bila periode itu dibuka lagi.
 */
class Notifikasi extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diubah_pada';

    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    protected $guarded = ['id_notifikasi'];

    protected $casts = ['dibaca_pada' => 'datetime', 'peringkat' => 'integer', 'nilai_preferensi' => 'float'];

    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'id_murid');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeUjian::class, 'id_periode');
    }

    public function scopeBelumDibaca(Builder $query): void
    {
        $query->whereNull('dibaca_pada');
    }

    /**
     * Menyesuaikan notifikasi sebuah periode dengan hasil perankingannya.
     * Periode aktif belum final, jadi notifikasinya dihapus; periode yang ditutup mendapat notifikasi
     * untuk juara tiap instrumen (yang sudah dibaca tetap ditandai dibaca bila juaranya sama).
     */
    public static function kirimUntukPeriode(PeriodeUjian $periode): void
    {
        if ($periode->isAktif()) {
            static::where('id_periode', $periode->id_periode)->delete();

            return;
        }

        $juara = [];
        foreach (app(SpkCalculator::class)->calculate($periode) as $instrumen => $hasil) {
            if ($r = $hasil['rankings'][0] ?? null) {
                $juara[$r['id_murid']] = [
                    'peringkat' => 1,
                    'nilai_preferensi' => $r['preference'],
                    'judul' => "Selamat! Anda murid berprestasi {$instrumen}",
                    'pesan' => "Anda meraih peringkat 1 kategori {$instrumen} pada {$periode->nama()} "
                        .'dengan nilai preferensi '.number_format($r['preference'], 4, ',', '.').'. Pertahankan prestasi Anda!',
                ];
            }
        }

        static::where('id_periode', $periode->id_periode)->whereNotIn('id_murid', array_keys($juara))->delete();
        foreach ($juara as $idMurid => $data) {
            static::updateOrCreate(['id_murid' => $idMurid, 'id_periode' => $periode->id_periode], $data);
        }
    }
}
