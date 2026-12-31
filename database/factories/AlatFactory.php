<?php

namespace Database\Factories;

use App\Enums\KondisiAlat;
use App\Models\Alat;
use App\Models\Kategori;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Alat>
 */
class AlatFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_kategori' => Kategori::factory(),
            'kode_alat' => strtoupper(fake()->unique()->bothify('DG-###-??')),
            'nama_alat' => fake()->words(3, true),
            'spesifikasi' => fake()->sentence(),
            'kondisi' => KondisiAlat::Baik,
            'stok' => fake()->numberBetween(3, 15),
            'foto' => null,
        ];
    }
}
