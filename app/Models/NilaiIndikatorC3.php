<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiIndikatorC3 extends Model
{
    protected $table = 'nilai_indikator_c3';

    protected $primaryKey = 'id_nilai_indikator';

    public $timestamps = false;

    protected $guarded = ['id_nilai_indikator'];

    public function penilaian(): BelongsTo
    {
        return $this->belongsTo(Penilaian::class, 'id_penilaian');
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(IndikatorC3::class, 'id_indikator');
    }
}
