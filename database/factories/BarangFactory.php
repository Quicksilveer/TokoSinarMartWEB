<?php

namespace Database\Factories;

use App\Models\Barang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barang>
 */
class BarangFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hargaBeli = fake()->numberBetween(10, 500) * 100;

        return [
            'kode' => fake()->unique()->bothify('BRG####'),
            'nama' => ucfirst(fake()->words(2, true)),
            'kategori' => fake()->randomElement(['Sembako', 'Minuman', 'Makanan Ringan', 'Perlengkapan Mandi', 'Rumah Tangga']),
            'satuan' => fake()->randomElement(['pcs', 'botol', 'bungkus', 'kg']),
            'harga_beli' => $hargaBeli,
            'harga_jual' => (int) round($hargaBeli * 1.2, -2),
            'harga_di_bawah_beli_disetujui' => false,
            'stok' => fake()->numberBetween(20, 100),
            'stok_minimum' => 10,
            'aktif' => true,
        ];
    }

    public function stokMenipis(): static
    {
        return $this->state(['stok' => 2, 'stok_minimum' => 10]);
    }

    public function nonaktif(): static
    {
        return $this->state(['aktif' => false]);
    }
}
