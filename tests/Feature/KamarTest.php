<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Kamar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesTestImages;
use Tests\TestCase;

class KamarTest extends TestCase
{
    use CreatesTestImages;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Sanctum::actingAs(Admin::factory()->create());
    }

    public function test_store_creates_kamar_with_multiple_images(): void
    {
        $response = $this->post('/api/admin/kamar', [
            'nama_kamar' => 'Kamar Test',
            'deskripsi' => 'Deskripsi',
            'jenis_kasur' => 'King Size',
            'status' => 'available',
            'luas' => '3x4',
            'kapasitas' => 2,
            'harga_harian' => 100000,
            'harga_mingguan' => 600000,
            'harga_bulanan' => 2000000,
            'gambar' => [$this->fakeImage('a.png'), $this->fakeImage('b.png')],
            'cover_index' => 1,
            'link_traveloka' => 'https://traveloka.test/room',
            'link_agoda' => 'https://agoda.test/room',
            'link_tiketcom' => 'https://tiketcom.test/room',
            'fasilitas_ids' => [],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'kamar-test')
            ->assertJsonPath('data.link_traveloka', 'https://traveloka.test/room')
            ->assertJsonCount(2, 'data.gambar_kamar')
            ->assertJsonPath('data.gambar_kamar.1.is_cover', true);

        $this->assertSame(2, Kamar::first()->gambarKamar()->count());
        Storage::disk('public')->assertExists(Kamar::first()->gambar);
    }

    public function test_update_can_change_previously_ignored_fields(): void
    {
        $kamar = Kamar::factory()->create([
            'status' => 'available',
            'jenis_kasur' => 'Single Bed',
        ]);

        $response = $this->putJson("/api/admin/kamar/{$kamar->id}", [
            'status' => 'not_available',
            'jenis_kasur' => 'Double Bed',
            'link_traveloka' => 'https://traveloka.test/new',
            'link_agoda' => 'https://agoda.test/new',
            'link_tiketcom' => 'https://tiketcom.test/new',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'not_available')
            ->assertJsonPath('data.jenis_kasur', 'Double Bed');

        $kamar->refresh();
        $this->assertSame('https://traveloka.test/new', $kamar->link_traveloka);
        $this->assertSame('https://agoda.test/new', $kamar->link_agoda);
        $this->assertSame('https://tiketcom.test/new', $kamar->link_tiketcom);
    }

    public function test_update_can_replace_images(): void
    {
        $kamar = Kamar::factory()->create(['gambar' => 'kamar/old.jpg']);
        Storage::disk('public')->put('kamar/old.jpg', 'old');
        $kamar->gambarKamar()->create([
            'path' => 'kamar/old.jpg',
            'is_cover' => true,
            'urutan' => 0,
        ]);

        $response = $this->put("/api/admin/kamar/{$kamar->id}", [
            'gambar' => [$this->fakeImage('new1.png'), $this->fakeImage('new2.png')],
            'cover_index' => 0,
        ], ['Accept' => 'application/json']);

        $response->assertOk()->assertJsonCount(2, 'data.gambar_kamar');

        $this->assertSame(2, $kamar->gambarKamar()->count());
        Storage::disk('public')->assertMissing('kamar/old.jpg');
    }

    public function test_slug_is_permanent_when_name_changes(): void
    {
        $kamar = Kamar::factory()->create(['nama_kamar' => 'Nama Lama']);
        $slug = $kamar->slug;

        $this->putJson("/api/admin/kamar/{$kamar->id}", [
            'nama_kamar' => 'Nama Baru',
        ])->assertOk();

        $this->assertSame($slug, $kamar->fresh()->slug);
    }

    public function test_duplicate_name_gets_unique_slug_instead_of_error(): void
    {
        Kamar::factory()->create(['nama_kamar' => 'Duplikat']);

        $response = $this->post('/api/admin/kamar', [
            'nama_kamar' => 'Duplikat',
            'deskripsi' => 'Deskripsi',
            'luas' => '3x4',
            'kapasitas' => 2,
            'harga_harian' => 100000,
            'harga_mingguan' => 600000,
            'harga_bulanan' => 2000000,
            'gambar' => [$this->fakeImage()],
            'fasilitas_ids' => [],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('data.slug', 'duplikat-2');
    }
}
