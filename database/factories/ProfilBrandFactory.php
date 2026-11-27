<?php

namespace Database\Factories;

use App\Models\ProfilBrand;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfilBrand>
 */
class ProfilBrandFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_brand' => 'Bale Hong Homestay',
            'no_telp' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
            'hero_title' => fake()->sentence(),
            'hero_description' => fake()->paragraph(),
            'cerita_title' => fake()->sentence(),
            'cerita_description' => fake()->paragraph(),
            'instagram' => 'https://instagram.com/balehong',
            'tiktok' => 'https://www.tiktok.com/@balehong',
            'visi' => fake()->sentence(),
            'misi' => fake()->paragraph(),
            'maps_url' => fake()->url(),
        ];
    }
}
