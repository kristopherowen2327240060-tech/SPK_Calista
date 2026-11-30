<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IndikatorC3 extends Model
{
    protected $table = 'indikator_c3';

    protected $primaryKey = 'id_indikator';

    public $timestamps = false;

    protected $guarded = ['id_indikator'];

    public function nilai(): HasMany
    {
        return $this->hasMany(NilaiIndikatorC3::class, 'id_indikator');
    }
}
