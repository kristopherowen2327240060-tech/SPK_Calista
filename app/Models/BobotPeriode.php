<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bobot kriteria yang dibekukan saat sebuah periode ujian ditutup. */
class BobotPeriode extends Model
{
    protected $table = 'bobot_periode';

    protected $primaryKey = 'id_bobot_periode';

    public $timestamps = false;

    protected $guarded = ['id_bobot_periode'];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeUjian::class, 'id_periode');
    }

    public function kriteria(): BelongsTo
    {
        return $this->belongsTo(Kriteria::class, 'id_kriteria');
    }
}
