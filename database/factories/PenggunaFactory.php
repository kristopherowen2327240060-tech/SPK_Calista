<?php

namespace Database\Factories;

use App\Models\Pengguna;
use App\Models\Peran;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pengguna> */
class PenggunaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'id_peran' => Peran::where('nama_peran', 'murid')->value('id_peran'),
            'nama' => fake()->name(),
            'email' => fake()->unique()->userName().'@'.Pengguna::DOMAIN_EMAIL,
            'kata_sandi' => 'password',
        ];
    }
}
