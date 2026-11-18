<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Fasilitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FasilitasTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_update_keeps_existing_slug(): void
    {
        Sanctum::actingAs(Admin::factory()->create());

        $fasilitas = Fasilitas::create([
            'nama_fasilitas' => 'Kasur',
            'slug' => 'kasur',
            'kategori' => 'Umum',
        ]);

        $this->putJson("/api/admin/fasilitas/{$fasilitas->id}", [
            'kategori' => 'Kamar',
        ])->assertOk()->assertJsonPath('data.kategori', 'Kamar');

        $this->assertSame('kasur', $fasilitas->fresh()->slug);
    }
}
