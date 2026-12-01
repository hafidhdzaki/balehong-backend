<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Fasilitas;
use App\Models\Galeri;
use App\Models\TempatTerdekat;
use App\Models\Ulasan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesTestImages;
use Tests\TestCase;

/**
 * Validasi sisi server untuk ulasan publik, galeri, profil brand, dan bulk-sync (audit M-06, M-07).
 */
class ValidationHardeningTest extends TestCase
{
    use CreatesTestImages;
    use RefreshDatabase;

    // ---- Ulasan publik (tanpa login) -----------------------------------------

    public function test_review_text_is_limited_to_1000_characters(): void
    {
        $this->postJson('/api/ulasan', ['nama_pengunjung' => 'Tamu', 'rating' => 5, 'teks' => str_repeat('a', 1001)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('teks');

        $this->postJson('/api/ulasan', ['nama_pengunjung' => 'Tamu', 'rating' => 5, 'teks' => str_repeat('a', 1000)])
            ->assertCreated();

        $this->assertSame(1, Ulasan::count());
    }

    public function test_review_name_is_limited_to_100_characters(): void
    {
        $this->postJson('/api/ulasan', ['nama_pengunjung' => str_repeat('n', 101), 'rating' => 4, 'teks' => 'Bagus'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama_pengunjung');
    }

    // ---- Area admin ------------------------------------------------------------

    private function actAsAdmin(): Admin
    {
        Storage::fake('public');
        $admin = Admin::factory()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_gallery_accepts_only_known_categories(): void
    {
        $this->actAsAdmin();

        $this->post('/api/admin/galeri', ['foto' => $this->fakeImage('x.png'), 'kategori' => 'Bebas'], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('kategori');

        $this->assertSame(0, Galeri::count());
        $this->assertSame([], Storage::disk('public')->allFiles());

        foreach (['Kamar', 'Fasilitas', 'Suasana', 'Pengunjung'] as $kategori) {
            $this->post('/api/admin/galeri', ['foto' => $this->fakeImage('x.png'), 'kategori' => $kategori], ['Accept' => 'application/json'])
                ->assertCreated();
        }
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function badProfileLinks(): array
    {
        return [
            'maps javascript' => ['maps_url', 'javascript:alert(1)'],
            'instagram bukan url' => ['instagram', 'balehong.stay'],
            'tiktok data uri' => ['tiktok', 'data:text/html,<script>alert(1)</script>'],
            'video 1 javascript' => ['video_1', 'javascript:alert(1)'],
            'video 2 ftp' => ['video_2', 'ftp://example.test/v'],
            'video 3 tanpa skema' => ['video_3', 'tiktok.com/@a/video/1'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badProfileLinks')]
    public function test_profile_rejects_non_http_links(string $field, string $value): void
    {
        $this->actAsAdmin();

        $this->putJson('/api/admin/profil-brand', [$field => $value])
            ->assertStatus(422)
            ->assertJsonValidationErrors($field);
    }

    public function test_profile_accepts_http_links_and_empty_values(): void
    {
        $this->actAsAdmin();

        $this->putJson('/api/admin/profil-brand', [
            'maps_url' => 'https://maps.google.com/?q=bale+hong',
            'instagram' => 'https://instagram.com/balehong.stay',
            'tiktok' => '',
            'video_1' => 'https://www.tiktok.com/@balehong.stay/video/7123456789012345678',
        ])->assertOk();
    }

    public function test_bulk_facilities_rejects_malformed_items_without_changing_data(): void
    {
        $this->actAsAdmin();
        Fasilitas::factory()->create(['nama_fasilitas' => 'Mushola', 'kategori' => 'Umum']);

        $this->putJson('/api/admin/fasilitas/bulk', ['facilities' => ['bukan-objek']])->assertStatus(422);
        $this->putJson('/api/admin/fasilitas/bulk', ['facilities' => [['nama_fasilitas' => str_repeat('x', 256)]]])->assertStatus(422);
        $this->putJson('/api/admin/fasilitas/bulk', ['facilities' => [['nama_fasilitas' => 'Baru', 'kategori' => 'Aneh']]])->assertStatus(422);

        $this->assertSame(['Mushola'], Fasilitas::pluck('nama_fasilitas')->all());
    }

    public function test_bulk_facilities_still_syncs_valid_payloads(): void
    {
        $this->actAsAdmin();
        $old = Fasilitas::factory()->create(['nama_fasilitas' => 'Lama', 'kategori' => 'Umum']);

        $this->putJson('/api/admin/fasilitas/bulk', ['facilities' => [['nama_fasilitas' => 'Kolam Renang']]])->assertOk();

        $this->assertFalse(Fasilitas::whereKey($old->id)->exists());
        $this->assertTrue(Fasilitas::where('nama_fasilitas', 'Kolam Renang')->where('kategori', 'Umum')->exists());
    }

    public function test_bulk_nearby_places_rejects_malformed_items_without_changing_data(): void
    {
        $admin = $this->actAsAdmin();
        TempatTerdekat::create(['nama_tempat' => 'Pantai', 'jarak' => '2 km', 'id_admin' => $admin->id]);

        $this->putJson('/api/admin/tempat-terdekat/bulk', ['places' => ['bukan-objek']])->assertStatus(422);
        $this->putJson('/api/admin/tempat-terdekat/bulk', ['places' => [['nama_tempat' => str_repeat('x', 256), 'jarak' => '1 km']]])->assertStatus(422);

        $this->assertSame(['Pantai'], TempatTerdekat::pluck('nama_tempat')->all());
    }

    public function test_bulk_sync_with_empty_list_deletes_existing_umum_facilities_and_nearby_places(): void
    {
        $admin = $this->actAsAdmin();
        Fasilitas::factory()->create(['nama_fasilitas' => 'Parkir', 'kategori' => 'Umum']);
        Fasilitas::factory()->create(['nama_fasilitas' => 'AC', 'kategori' => 'Kamar']);
        TempatTerdekat::create(['nama_tempat' => 'Stasiun', 'jarak' => '3 km', 'id_admin' => $admin->id]);

        $this->putJson('/api/admin/fasilitas/bulk', ['facilities' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertSame(['AC'], Fasilitas::pluck('nama_fasilitas')->all());

        $this->putJson('/api/admin/tempat-terdekat/bulk', ['places' => []])
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertSame(0, TempatTerdekat::count());
    }
}
