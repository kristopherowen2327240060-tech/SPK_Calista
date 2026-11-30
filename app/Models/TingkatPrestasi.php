<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class TingkatPrestasi extends Model
{
    protected $table = 'tingkat_prestasi';

    protected $primaryKey = 'id_tingkat';

    public $timestamps = false;

    protected $guarded = ['id_tingkat'];

    /** Tingkat yang bisa dipilih; poin 1 diberikan otomatis oleh sistem. */
    public static function pilihan(): Collection
    {
        return static::where('poin', '>', 1)->orderByDesc('poin')->get();
    }
}
