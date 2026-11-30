<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BerkasBukti extends Model
{
    protected $table = 'berkas_bukti';

    protected $primaryKey = 'id_berkas';

    public $timestamps = false;

    protected $guarded = ['id_berkas'];

    public function prestasi(): BelongsTo
    {
        return $this->belongsTo(Prestasi::class, 'id_prestasi');
    }

    public function isGambar(): bool
    {
        return str_starts_with((string) $this->tipe_berkas, 'image/');
    }

    public function isVideo(): bool
    {
        return str_starts_with((string) $this->tipe_berkas, 'video/');
    }
}
