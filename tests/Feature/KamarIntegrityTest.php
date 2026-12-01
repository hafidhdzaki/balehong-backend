<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Fasilitas;
use App\Models\GambarKamar;
use App\Models\Kamar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesTestImages;
use Tests\TestCase;

/**
 * Integritas data kamar: invarian gambar/sampul, transaksi, dan validasi.
 * Mencakup temuan audit H-02, N-04, M-03, M-04, M-07.
 */
class KamarIntegrityTest extends TestCase
{
    use CreatesTestImages;
    use RefreshDatabase;

    private const JSON = ['Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Sanctum::actingAs(Admin::factory()->create());
    }

    protected function tearDown(): void
    {
        // Listener uji pada model ini tidak boleh bocor ke test lain.
        Fasilitas::flushEventListeners();
        GambarKamar::flushEventListeners();

        parent::tearDown();
    }

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return array_merge([
            'nama_kamar' => 'Kamar Integritas',
            'jenis_kasur' => 'Queen',
            'status' => 'available',
            'kapasitas' => 2,
            'harga_harian' => 250000,
            'harga_mingguan' => 1500000,
            'harga_bulanan' => 5000000,
            'gambar' => [$this->fakeImage('a.png')],
        ], $override);
    }

    private function createKamarWithImages(int $count): Kamar
    {
        $files = [];
        for ($i = 0; $i < $count; $i++) {
            $files[] = $this->fakeImage("img{$i}.png");
        }

        $id = $this->post('/api/admin/kamar', $this->payload(['gambar' => $files]), self::JSON)
            ->assertCreated()
            ->json('data.id');

        return Kamar::with('gambarKamar')->findOrFail($id);
    }

    // ---- H-02: gambar terakhir ------------------------------------------------

    public function test_cannot_delete_the_only_image_of_a_room(): void
    {
        $kamar = $this->createKamarWithImages(1);
        $gambar = $kamar->gambarKamar->first();

        $this->delete("/api/admin/kamar/{$kamar->id}/gambar/{$gambar->id}", [], self::JSON)
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertSame(1, GambarKamar::where('id_kamar', $kamar->id)->count());
        Storage::disk('public')->assertExists($gambar->path);
        $this->assertSame($gambar->path, $kamar->fresh()->gambar);
    }

    public function test_deleting_the_cover_reassigns_cover_and_removes_only_that_file(): void
    {
        $kamar = $this->createKamarWithImages(2);
        $cover = $kamar->gambarKamar->firstWhere('is_cover', true);
        $other = $kamar->gambarKamar->firstWhere('is_cover', false);

        $this->delete("/api/admin/kamar/{$kamar->id}/gambar/{$cover->id}", [], self::JSON)->assertOk();

        Storage::disk('public')->assertMissing($cover->path);
        Storage::disk('public')->assertExists($other->path);
        $this->assertTrue($other->fresh()->is_cover);
        $this->assertSame($other->path, $kamar->fresh()->gambar);
    }

    // ---- N-04: kamar lama tanpa baris sampul ---------------------------------

    public function test_uploading_to_a_legacy_room_makes_the_new_image_the_cover(): void
    {
        $kamar = Kamar::factory()->create(['gambar' => 'kamar/legacy-dead.jpg']);
        $this->assertSame(0, $kamar->gambarKamar()->count());

        $this->post("/api/admin/kamar/{$kamar->id}/gambar", ['gambar' => [$this->fakeImage('new.png')]], self::JSON)
            ->assertCreated();

        $new = $kamar->gambarKamar()->first();
        $this->assertNotNull($new);
        $this->assertTrue($new->is_cover);
        $this->assertSame($new->path, $kamar->fresh()->gambar);
        Storage::disk('public')->assertExists($new->path);
    }

    public function test_uploading_to_a_room_that_already_has_a_cover_keeps_it(): void
    {
        $kamar = $this->createKamarWithImages(1);
        $originalCover = $kamar->gambarKamar->first();

        $this->post("/api/admin/kamar/{$kamar->id}/gambar", ['gambar' => [$this->fakeImage('extra.png')]], self::JSON)
            ->assertCreated();

        $this->assertSame(2, $kamar->gambarKamar()->count());
        $this->assertTrue($originalCover->fresh()->is_cover);
        $this->assertSame($originalCover->path, $kamar->fresh()->gambar);
    }

    // ---- M-03: tidak ada efek samping sebelum validasi -----------------------

    public function test_validation_failure_creates_no_facilities_and_stores_no_files(): void
    {
        $this->post('/api/admin/kamar', $this->payload([
            'harga_harian' => -1,
            'facilities' => ['Jacuzzi'],
        ]), self::JSON)->assertStatus(422);

        $this->assertFalse(Fasilitas::where('nama_fasilitas', 'Jacuzzi')->exists());
        $this->assertSame(0, Kamar::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_facility_labels_are_created_once_in_room_category(): void
    {
        $this->post('/api/admin/kamar', $this->payload(['facilities' => ['Jacuzzi', ' jacuzzi ', 'AC']]), self::JSON)
            ->assertCreated()
            ->assertJsonCount(2, 'data.fasilitas');

        $this->assertSame(1, Fasilitas::where('slug', 'jacuzzi')->where('kategori', 'Kamar')->count());
    }

    // ---- M-04: transaksi ------------------------------------------------------

    public function test_failed_store_rolls_back_the_room_and_cleans_uploaded_files(): void
    {
        // Gagal setelah file ditulis dan baris kamar dibuat: semuanya harus dibatalkan.
        GambarKamar::creating(function () {
            throw new \RuntimeException('simulasi kegagalan DB');
        });

        $this->post('/api/admin/kamar', $this->payload(), self::JSON)->assertStatus(500);

        $this->assertSame(0, Kamar::count());
        $this->assertSame(0, GambarKamar::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_failed_update_keeps_old_images_and_cleans_new_files(): void
    {
        $kamar = $this->createKamarWithImages(2);
        $oldPaths = $kamar->gambarKamar->pluck('path')->sort()->values()->all();

        // Gagal saat gambar baru disimpan, setelah baris lama dihapus di dalam transaksi.
        GambarKamar::creating(function () {
            throw new \RuntimeException('simulasi kegagalan DB');
        });

        $this->post("/api/admin/kamar/{$kamar->id}", [
            '_method' => 'PUT',
            'gambar' => [$this->fakeImage('replacement.png')],
        ], self::JSON)->assertStatus(500);

        $this->assertSame($oldPaths, $kamar->gambarKamar()->pluck('path')->sort()->values()->all());
        $files = collect(Storage::disk('public')->allFiles())->sort()->values()->all();
        $this->assertSame($oldPaths, $files);
    }

    public function test_successful_update_replaces_images_and_removes_old_files(): void
    {
        $kamar = $this->createKamarWithImages(2);
        $oldPaths = $kamar->gambarKamar->pluck('path')->all();

        $this->post("/api/admin/kamar/{$kamar->id}", [
            '_method' => 'PUT',
            'gambar' => [$this->fakeImage('replacement.png')],
        ], self::JSON)->assertOk()->assertJsonCount(1, 'data.gambar_kamar');

        foreach ($oldPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_destroy_removes_rows_and_files(): void
    {
        $kamar = $this->createKamarWithImages(2);

        $this->delete("/api/admin/kamar/{$kamar->id}", [], self::JSON)->assertOk();

        $this->assertSame(0, Kamar::count());
        $this->assertSame(0, GambarKamar::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    // ---- M-07: validasi -------------------------------------------------------

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function invalidRoomFields(): array
    {
        return [
            'kapasitas nol' => [['kapasitas' => 0], 'kapasitas'],
            'kapasitas terlalu besar' => [['kapasitas' => 101], 'kapasitas'],
            'harga harian negatif' => [['harga_harian' => -5000], 'harga_harian'],
            'harga mingguan negatif' => [['harga_mingguan' => -1], 'harga_mingguan'],
            'harga bulanan melebihi kolom' => [['harga_bulanan' => 99999999999], 'harga_bulanan'],
            'link javascript' => [['link_agoda' => 'javascript:alert(1)'], 'link_agoda'],
            'link bukan http' => [['link_traveloka' => 'ftp://example.test/a'], 'link_traveloka'],
            'link tanpa skema' => [['link_tiketcom' => 'tiket.com/hotel'], 'link_tiketcom'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidRoomFields')]
    public function test_store_rejects_invalid_numbers_and_links(array $override, string $field): void
    {
        $this->post('/api/admin/kamar', $this->payload($override), self::JSON)
            ->assertStatus(422)
            ->assertJsonValidationErrors($field);

        $this->assertSame(0, Kamar::count());
    }

    public function test_update_rejects_negative_price(): void
    {
        $kamar = $this->createKamarWithImages(1);

        $this->put("/api/admin/kamar/{$kamar->id}", ['harga_harian' => -10], self::JSON)
            ->assertStatus(422)
            ->assertJsonValidationErrors('harga_harian');

        $this->assertSame(250000, (int) $kamar->fresh()->harga_harian);
    }

    public function test_valid_links_and_boundary_values_are_accepted(): void
    {
        $this->post('/api/admin/kamar', $this->payload([
            'kapasitas' => 1,
            'harga_harian' => 0,
            'link_traveloka' => 'https://www.traveloka.com/id-id/hotel/x',
        ]), self::JSON)->assertCreated();
    }

    public function test_update_syncs_fasilitas_labels_even_without_fasilitas_ids(): void
    {
        $kamar = $this->createKamarWithImages(1);

        $this->putJson("/api/admin/kamar/{$kamar->id}", [
            'fasilitas_labels' => ['Smart Lock', 'Water Heater'],
        ])->assertOk()->assertJsonCount(2, 'data.fasilitas');

        $this->assertSame(
            ['Smart Lock', 'Water Heater'],
            $kamar->fresh('fasilitas')->fasilitas->pluck('nama_fasilitas')->all()
        );
    }
}
