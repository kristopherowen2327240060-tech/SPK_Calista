<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kriteria extends Model
{
    protected $table = 'kriteria';

    protected $primaryKey = 'id_kriteria';

    public $timestamps = false;

    protected $guarded = ['id_kriteria'];

    /** Nilai C3 berasal dari form guru dan C5 dari bukti prestasi, jadi tidak diketik manual. */
    public const OTOMATIS = ['C3', 'C5'];

    public const KETERANGAN = [
        'C1' => 'Mengukur daya baca (sight-reading) dan ketepatan pemahaman partitur musik.',
        'C2' => 'Merefleksikan pencapaian evaluasi teori dan teknik periodik murid.',
        'C3' => 'Mencerminkan kedisiplinan dan progres murid selama pembelajaran di kelas.',
        'C4' => 'Mengukur partisipasi murid dalam acara pertunjukan resmi yayasan.',
        'C5' => 'Pencapaian/keikutsertaan dalam kompetisi atau pertunjukan musik luar lembaga.',
    ];

    public function penilaian(): HasMany
    {
        return $this->hasMany(Penilaian::class, 'id_kriteria');
    }

    public function isOtomatis(): bool
    {
        return in_array($this->kode_kriteria, self::OTOMATIS, true);
    }

    public function keterangan(): string
    {
        return self::KETERANGAN[$this->kode_kriteria] ?? '';
    }
}
