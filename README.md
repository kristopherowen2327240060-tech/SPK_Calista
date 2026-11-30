# SPK Murid Berprestasi Calista Music Palembang

Sistem pendukung keputusan pemilihan murid berprestasi dengan metode hybrid SAW-TOPSIS, berbasis Laravel 12.

## Fitur per peran

| Peran | Akses |
|---|---|
| Admin | Kelola murid, akun, kriteria, nilai C1/C2/C4, verifikasi bukti C5, perankingan, laporan |
| Pemilik | Sama seperti admin, kecuali verifikasi bukti C5 |
| Guru | Input nilai C3, melihat data, perankingan, laporan |
| Murid | Transkrip nilai sendiri, kirim bukti prestasi C5 |

## Kriteria

| Kode | Kriteria | Bobot | Ternormalisasi |
|---|---|---|---|
| C1 | Kemahiran Not Balok | 70 | 18,42% |
| C2 | Nilai Ujian | 80 | 21,05% |
| C3 | Penilaian Kinerja dari Guru | 80 | 21,05% |
| C4 | Tingkat Keaktifan Konser Internal | 60 | 15,79% |
| C5 | Prestasi Tambahan Eksternal | 90 | 23,68% |

## Menjalankan

Butuh PHP 8.2+, Composer, dan MySQL/MariaDB.

1. `composer install`
2. Salin `.env.example` menjadi `.env`, lalu atur koneksi database
3. `php artisan key:generate`
4. `php artisan migrate`
5. `php artisan db:seed` (opsional, data contoh)
6. `php artisan serve`

Atur `upload_max_filesize` dan `post_max_size` di `php.ini` minimal 40M untuk unggahan bukti.

Lupa kata sandi admin: `php artisan akun:sandi`. Menjalankan tes: `php artisan test`.

Diagram (activity, sequence, ERD) ada di `docs/diagram`.
