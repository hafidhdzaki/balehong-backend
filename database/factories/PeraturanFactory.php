<?php

namespace Database\Factories;

use App\Models\Peraturan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Peraturan>
 */
class PeraturanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'deskripsi' => fake()->sentence(),
        ];
    }
}
