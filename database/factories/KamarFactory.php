<?php

namespace Database\Factories;

use App\Models\Kamar;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kamar>
 */
class KamarFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_kamar' => 'Kamar '.fake()->unique()->words(2, true),
            'deskripsi' => fake()->paragraph(),
            'jenis_kasur' => fake()->randomElement(['Single Bed', 'Double Bed', 'King Size']),
            'status' => fake()->randomElement(['available', 'not_available']),
            'luas' => fake()->randomElement(['2x3', '3x4', '4x4']),
            'kapasitas' => fake()->numberBetween(1, 4),
            'gambar' => 'kamar/placeholder.jpg',
            'harga_harian' => fake()->numberBetween(50000, 150000),
            'harga_mingguan' => fake()->numberBetween(200000, 700000),
            'harga_bulanan' => fake()->numberBetween(1000000, 3000000),
            'link_booking' => fake()->url(),
            'link_traveloka' => fake()->url(),
            'link_agoda' => fake()->url(),
            'link_tiketcom' => fake()->url(),
        ];
    }
}
