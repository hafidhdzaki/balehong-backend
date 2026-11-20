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

    public function test_store_gambar_appends_image_without_deleting_existing(): void
    {
        $kamar = Kamar::factory()->create(['gambar' => 'kamar/initial.jpg']);
        Storage::disk('public')->put('kamar/initial.jpg', 'initial');
        $initial = $kamar->gambarKamar()->create([
            'path' => 'kamar/initial.jpg',
            'is_cover' => true,
            'urutan' => 0,
        ]);

        $response = $this->post("/api/admin/kamar/{$kamar->id}/gambar", [
            'gambar' => [$this->fakeImage('added.png')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(2, 'kamar.gambar_kamar');

        $this->assertSame(2, $kamar->gambarKamar()->count());
        Storage::disk('public')->assertExists('kamar/initial.jpg');

        $added = $kamar->gambarKamar()->where('id', '!=', $initial->id)->first();
        $this->assertNotNull($added);
        $this->assertSame(1, $added->urutan);
        $this->assertFalse($added->is_cover);
        Storage::disk('public')->assertExists($added->path);
    }

    public function test_destroy_gambar_removes_single_image_and_updates_cover_if_needed(): void
    {
        $kamar = Kamar::factory()->create(['gambar' => 'kamar/img1.jpg']);
        Storage::disk('public')->put('kamar/img1.jpg', 'img1');
        Storage::disk('public')->put('kamar/img2.jpg', 'img2');

        $img1 = $kamar->gambarKamar()->create([
            'path' => 'kamar/img1.jpg',
            'is_cover' => true,
            'urutan' => 0,
        ]);
        $img2 = $kamar->gambarKamar()->create([
            'path' => 'kamar/img2.jpg',
            'is_cover' => false,
            'urutan' => 1,
        ]);

        // Delete the cover image (img1)
        $response = $this->deleteJson("/api/admin/kamar/{$kamar->id}/gambar/{$img1->id}");

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $img1->id)
            ->assertJsonCount(1, 'kamar.gambar_kamar');

        Storage::disk('public')->assertMissing('kamar/img1.jpg');
        Storage::disk('public')->assertExists('kamar/img2.jpg');
        $this->assertSame(1, $kamar->gambarKamar()->count());

        // Cover should have fallen back to img2
        $kamar->refresh();
        $img2->refresh();
        $this->assertTrue($img2->is_cover);
        $this->assertSame('kamar/img2.jpg', $kamar->gambar);
    }

    public function test_destroy_gambar_returns_404_if_image_belongs_to_another_room(): void
    {
        $kamar1 = Kamar::factory()->create();
        $kamar2 = Kamar::factory()->create();

        $imgOther = $kamar2->gambarKamar()->create([
            'path' => 'kamar/other.jpg',
            'is_cover' => true,
            'urutan' => 0,
        ]);

        $response = $this->deleteJson("/api/admin/kamar/{$kamar1->id}/gambar/{$imgOther->id}");
        $response->assertNotFound();
    }

    public function test_set_cover_gambar_switches_cover(): void
    {
        $kamar = Kamar::factory()->create(['gambar' => 'kamar/img1.jpg']);
        $img1 = $kamar->gambarKamar()->create([
            'path' => 'kamar/img1.jpg',
            'is_cover' => true,
            'urutan' => 0,
        ]);
        $img2 = $kamar->gambarKamar()->create([
            'path' => 'kamar/img2.jpg',
            'is_cover' => false,
            'urutan' => 1,
        ]);

        $response = $this->putJson("/api/admin/kamar/{$kamar->id}/gambar/{$img2->id}/cover");
        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.is_cover', true);

        $kamar->refresh();
        $img1->refresh();
        $img2->refresh();

        $this->assertFalse($img1->is_cover);
        $this->assertTrue($img2->is_cover);
        $this->assertSame('kamar/img2.jpg', $kamar->gambar);
    }

    public function test_room_image_endpoints_work_with_rooms_and_images_aliases(): void
    {
        $kamar = Kamar::factory()->create(['gambar' => 'kamar/initial.jpg']);
        Storage::disk('public')->put('kamar/initial.jpg', 'initial');
        $initial = $kamar->gambarKamar()->create([
            'path' => 'kamar/initial.jpg',
            'is_cover' => true,
            'urutan' => 0,
        ]);

        // Test POST /admin/rooms/{id}/images
        $response = $this->post("/api/admin/rooms/{$kamar->id}/images", [
            'images' => [$this->fakeImage('alias.png')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated();
        $this->assertSame(2, $kamar->gambarKamar()->count());

        $newImg = $kamar->gambarKamar()->where('id', '!=', $initial->id)->first();

        // Test DELETE /admin/rooms/{id}/images/{gid}
        $delResponse = $this->deleteJson("/api/admin/rooms/{$kamar->id}/images/{$newImg->id}");
        $delResponse->assertOk();
        $this->assertSame(1, $kamar->gambarKamar()->count());
    }
}
