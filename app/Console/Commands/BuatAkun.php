<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Console\Command;

/** Membuat akun dari terminal, misalnya admin pertama setelah semua akun dikosongkan: php artisan akun:buat */
class BuatAkun extends Command
{
    protected $signature = 'akun:buat';

    protected $description = 'Membuat akun pengguna baru (email wajib @'.Pengguna::DOMAIN_EMAIL.')';

    public function handle(): int
    {
        $nama = trim((string) $this->ask('Nama lengkap'));
        $email = mb_strtolower(trim((string) $this->ask('Email (@'.Pengguna::DOMAIN_EMAIL.')')));
        $role = $this->choice('Role', Peran::orderBy('id_peran')->pluck('nama_peran')->all(), 'admin');

        if ($nama === '') {
            $this->error('Nama wajib diisi. Tidak ada yang dibuat.');

            return self::FAILURE;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! Pengguna::emailDiizinkan($email)) {
            $this->error('Email harus memakai domain @'.Pengguna::DOMAIN_EMAIL.'. Tidak ada yang dibuat.');

            return self::FAILURE;
        }

        if (Pengguna::where('email', $email)->exists()) {
            $this->error('Email tersebut sudah dipakai akun lain. Tidak ada yang dibuat.');

            return self::FAILURE;
        }

        if ($role === 'murid') {
            $this->error('Akun murid dibuat lewat menu Kelola Akun agar bisa dihubungkan ke data murid.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi (minimal 8 karakter, tidak terlihat saat diketik)');
        if (mb_strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter. Tidak ada yang dibuat.');

            return self::FAILURE;
        }

        if ($password !== (string) $this->secret('Ulangi kata sandi')) {
            $this->error('Kata sandi tidak sama. Tidak ada yang dibuat.');

            return self::FAILURE;
        }

        // Kata sandi di-hash otomatis oleh cast pada model Pengguna
        Pengguna::create([
            'nama' => $nama,
            'email' => $email,
            'kata_sandi' => $password,
            'id_peran' => Peran::where('nama_peran', $role)->value('id_peran'),
            'waktu_ganti_sandi' => now(),
        ]);

        $this->info("Akun {$nama} ({$email}) dengan role {$role} berhasil dibuat.");

        return self::SUCCESS;
    }
}
