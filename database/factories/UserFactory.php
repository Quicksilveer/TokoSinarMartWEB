<?php

namespace Database\Factories;

use App\Enums\Peran;
use App\Models\Pemasok;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password_hash' => static::$password ??= Hash::make('password'),
            'peran' => Peran::Kasir,
            'aktif' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function pemilik(): static
    {
        return $this->state(['peran' => Peran::Pemilik]);
    }

    public function adminGudang(): static
    {
        return $this->state(['peran' => Peran::AdminGudang]);
    }

    public function kasir(): static
    {
        return $this->state(['peran' => Peran::Kasir]);
    }

    public function pemasok(?int $pemasokId = null): static
    {
        return $this->state(fn (): array => [
            'peran' => Peran::Pemasok,
            'pemasok_id' => $pemasokId ?? Pemasok::query()->create(['nama' => fake()->company(), 'kontak' => fake()->phoneNumber()])->id,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(['aktif' => false]);
    }
}
