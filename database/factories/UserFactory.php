<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Peminjam,
            'kelas_unit' => 'XII RPL 1',
            'kontak' => fake()->phoneNumber(),
            'status' => 'aktif',
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'kelas_unit' => 'Staff IT',
        ]);
    }

    public function petugas(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Petugas,
            'kelas_unit' => 'Laboran IT',
        ]);
    }

    public function peminjam(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Peminjam,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => [
            'status' => 'nonaktif',
        ]);
    }
}
