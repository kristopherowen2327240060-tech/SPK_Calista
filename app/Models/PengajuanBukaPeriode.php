<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pengajuan admin untuk membuka kembali periode yang sudah ditutup; diputuskan oleh pemilik. */
class PengajuanBukaPeriode extends Model
{
    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = 'diubah_pada';

    public const STATUS = ['menunggu' => 'Menunggu pemilik', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];

    protected $table = 'pengajuan_buka_periode';

    protected $primaryKey = 'id_pengajuan';

    protected $guarded = ['id_pengajuan'];

    protected $attributes = ['status' => 'menunggu'];

    protected $casts = ['waktu_diputuskan' => 'datetime'];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeUjian::class, 'id_periode');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengaju');
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pemeriksa');
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status];
    }
}
