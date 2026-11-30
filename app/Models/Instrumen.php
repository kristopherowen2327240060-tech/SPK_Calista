<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Instrumen extends Model
{
    protected $table = 'instrumen';

    protected $primaryKey = 'id_instrumen';

    public $timestamps = false;

    protected $guarded = ['id_instrumen'];

    public function murid(): HasMany
    {
        return $this->hasMany(Murid::class, 'id_instrumen');
    }
}
