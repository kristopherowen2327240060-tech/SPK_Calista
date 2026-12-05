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

    /** Panduan penilaian skala 1-5 per kriteria: [nilai => keterangan]. Kriteria tanpa panduan hanya memakai predikat. */
    public const RUBRIK = [
        'C1' => [
            5 => 'Mampu membaca sight-reading notasi kompleks dengan tempo dan ritme sempurna tanpa jeda.',
            4 => 'Mampu membaca not balok dengan lancar, hanya sedikit jeda pada tangga nada/ritme rumit.',
            3 => 'Mampu membaca notasi dasar hingga menengah, namun masih membutuhkan bantuan petunjuk tempo.',
            2 => 'Hanya bisa membaca not balok tingkat dasar dan sering keliru dalam membaca durasi ketukan.',
            1 => 'Belum bisa membaca not balok secara mandiri.',
        ],
    ];

    /** @return array<int, string> */
    public function rubrik(): array
    {
        return self::RUBRIK[$this->kode_kriteria] ?? [];
    }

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
