<?php

namespace Tests\Feature;

use App\Models\Ulasan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UlasanTest extends TestCase
{
    use RefreshDatabase;

    public function test_blank_name_is_stored_as_anonim(): void
    {
        $response = $this->postJson('/api/ulasan', [
            'nama_pengunjung' => '   ',
            'rating' => 5,
            'teks' => 'Bagus sekali',
        ]);

        $response->assertCreated()->assertJsonPath('data.nama_pengunjung', 'Anonim');
    }

    public function test_reviews_can_be_paginated(): void
    {
        Ulasan::factory()->count(3)->create();

        $response = $this->getJson('/api/ulasan?paginate=1&per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2);
    }
}
