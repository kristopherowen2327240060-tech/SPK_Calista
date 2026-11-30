<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use Illuminate\Console\Command;

/** Untuk keadaan darurat saat admin lupa kata sandi: php artisan akun:sandi */
class ResetSandi extends Command
{
    protected $signature = 'akun:sandi {email? : Email akun}';

    protected $description = 'Mengatur ulang kata sandi sebuah akun';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (! $email) {
            $this->table(['Nama', 'Email', 'Role'], Pengguna::orderBy('id_peran')->get()->map(fn ($p) => [$p->nama, $p->email, $p->namaPeran()])->all());
            $email = $this->ask('Email akun yang akan diatur ulang');
        }

        $user = Pengguna::where('email', trim((string) $email))->first();
        if (! $user) {
            $this->error('Akun dengan email tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi baru (minimal 8 karakter, tidak terlihat saat diketik)');
        if (mb_strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        if ($password !== (string) $this->secret('Ulangi kata sandi baru')) {
            $this->error('Kata sandi tidak sama. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        // Di-hash otomatis oleh cast pada model Pengguna
        $user->update(['kata_sandi' => $password, 'waktu_ganti_sandi' => null]);
        $user->endSessions();
        $this->info("Kata sandi {$user->nama} ({$user->email}) berhasil diatur ulang.");

        return self::SUCCESS;
    }
}
