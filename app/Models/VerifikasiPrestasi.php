<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerifikasiPrestasi extends Model
{
    protected $table = 'verifikasi_prestasi';

    protected $primaryKey = 'id_verifikasi';

    public $timestamps = false;

    protected $guarded = ['id_verifikasi'];

    protected $casts = ['waktu_verifikasi' => 'datetime'];

    public function prestasi(): BelongsTo
    {
        return $this->belongsTo(Prestasi::class, 'id_prestasi');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna');
    }

    public function tingkat(): BelongsTo
    {
        return $this->belongsTo(TingkatPrestasi::class, 'id_tingkat');
    }
}
