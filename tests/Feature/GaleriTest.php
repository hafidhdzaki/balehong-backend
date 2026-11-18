<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Galeri;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesTestImages;
use Tests\TestCase;

class GaleriTest extends TestCase
{
    use CreatesTestImages;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Sanctum::actingAs(Admin::factory()->create());
    }

    public function test_update_can_change_category_and_replace_photo(): void
    {
        $galeri = Galeri::create([
            'foto' => 'galeri/old.jpg',
            'kategori' => 'Kamar',
            'width' => 100,
            'height' => 100,
        ]);

        Storage::disk('public')->put('galeri/old.jpg', 'old');

        $response = $this->put("/api/admin/galeri/{$galeri->id}", [
            'kategori' => 'Area Umum',
            'foto' => $this->fakeImage('new.png'),
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJsonPath('data.kategori', 'Area Umum');

        $galeri->refresh();
        $this->assertNotSame('galeri/old.jpg', $galeri->foto);
        $this->assertSame(1, $galeri->width);
        $this->assertSame(1, $galeri->height);
        Storage::disk('public')->assertMissing('galeri/old.jpg');
    }
}
