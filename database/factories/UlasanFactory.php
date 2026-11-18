<?php

namespace Database\Factories;

use App\Models\Ulasan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ulasan>
 */
class UlasanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_pengunjung' => fake()->name(),
            'rating' => fake()->numberBetween(1, 5),
            'teks' => fake()->paragraph(),
            'status' => 'publish',
        ];
    }
}
