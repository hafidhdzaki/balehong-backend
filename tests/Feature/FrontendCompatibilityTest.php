<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Galeri;
use App\Models\ProfilBrand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesTestImages;
use Tests\TestCase;

class FrontendCompatibilityTest extends TestCase
{
    use CreatesTestImages;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_login_with_email_or_username(): void
    {
        Admin::factory()->create([
            'username' => 'admin_fe',
            'email' => 'admin_fe@balehong.com',
            'password' => Hash::make('password123'),
        ]);

        // Login with username
        $resUser = $this->postJson('/api/login', [
            'username' => 'admin_fe',
            'password' => 'password123',
        ]);
        $resUser->assertOk()->assertJsonPath('message', 'Login Berhasil!');

        // Login with email
        $resEmail = $this->postJson('/api/login', [
            'username' => 'admin_fe@balehong.com',
            'password' => 'password123',
        ]);
        $resEmail->assertOk()->assertJsonPath('message', 'Login Berhasil!');
    }

    public function test_change_password_without_confirmation_field(): void
    {
        $admin = Admin::factory()->create([
            'password' => Hash::make('oldpass123'),
        ]);
        Sanctum::actingAs($admin);

        // FE sends oldPassword & newPassword without confirmation
        $response = $this->putJson('/api/admin/ganti-password', [
            'oldPassword' => 'oldpass123',
            'newPassword' => 'newsecret123',
        ]);

        $response->assertOk()->assertJsonPath('message', 'Password berhasil diubah');
        $this->assertTrue(Hash::check('newsecret123', $admin->fresh()->password));
    }

    public function test_kamar_store_and_update_with_camel_case_and_unavailable_status(): void
    {
        Sanctum::actingAs(Admin::factory()->create());

        $response = $this->post('/api/admin/kamar', [
            'name' => 'Deluxe Suite',
            'bedType' => 'King Bed',
            'capacity' => '3',
            'pricePerDay' => '350000',
            'pricePerWeek' => '2100000',
            'pricePerMonth' => '7000000',
            'status' => 'unavailable',
            'bookingLinks' => [
                'traveloka' => 'https://traveloka.com/room1',
                'agoda' => 'https://agoda.com/room1',
            ],
            'facilities' => ['AC', 'Smart TV'],
            'gambar' => [$this->fakeImage('deluxe.jpg')],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.nama_kamar', 'Deluxe Suite')
            ->assertJsonPath('data.name', 'Deluxe Suite')
            ->assertJsonPath('data.status', 'not_available')
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.prices.daily', 350000)
            ->assertJsonPath('data.bookingLinks.traveloka', 'https://traveloka.com/room1');

        $kamarId = $response->json('data.id');

        // Test update via POST method (supporting multipart update)
        $updateRes = $this->post("/api/admin/kamar/{$kamarId}", [
            'status' => 'available',
            'pricePerDay' => '400000',
        ], ['Accept' => 'application/json']);

        $updateRes->assertOk()
            ->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.available', true)
            ->assertJsonPath('data.prices.daily', 400000);
    }

    public function test_review_store_via_reviews_alias_with_frontend_payload(): void
    {
        $response = $this->postJson('/api/reviews', [
            'name' => 'Budi Santoso',
            'rating' => 5,
            'content' => 'Pelayanan ramah dan tempat sangat bersih.',
            'isAnonymous' => false,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.nama_pengunjung', 'Budi Santoso')
            ->assertJsonPath('data.name', 'Budi Santoso')
            ->assertJsonPath('data.author', 'Budi Santoso')
            ->assertJsonPath('data.content', 'Pelayanan ramah dan tempat sangat bersih.')
            ->assertJsonPath('data.isArchived', false);

        $reviewId = $response->json('data.id');

        // Test admin update status using isArchived boolean
        Sanctum::actingAs(Admin::factory()->create());
        $statusRes = $this->putJson("/api/admin/reviews/{$reviewId}/status", [
            'isArchived' => true,
        ]);

        $statusRes->assertOk()
            ->assertJsonPath('data.status', 'arsip')
            ->assertJsonPath('data.isArchived', true);
    }

    public function test_peraturan_store_and_resource_with_judul_and_deskripsi(): void
    {
        Sanctum::actingAs(Admin::factory()->create());

        $response = $this->postJson('/api/admin/peraturan', [
            'title' => 'Jam Check-in',
            'description' => 'Check in mulai jam 14.00 WIB.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.judul', 'Jam Check-in')
            ->assertJsonPath('data.title', 'Jam Check-in')
            ->assertJsonPath('data.deskripsi', 'Check in mulai jam 14.00 WIB.')
            ->assertJsonPath('data.description', 'Check in mulai jam 14.00 WIB.');
    }

    public function test_fasilitas_defaults_to_umum_and_bulk_sync(): void
    {
        Sanctum::actingAs(Admin::factory()->create());

        // Single store with only 'name'
        $singleRes = $this->postJson('/api/admin/fasilitas', [
            'name' => 'Wifi 100Mbps',
        ]);
        $singleRes->assertCreated()
            ->assertJsonPath('data.nama_fasilitas', 'Wifi 100Mbps')
            ->assertJsonPath('data.kategori', 'Umum');

        // Bulk sync
        $bulkRes = $this->postJson('/api/admin/fasilitas/bulk', [
            ['name' => 'Dapur Bersama'],
            ['name' => 'Area Parkir'],
        ]);
        $bulkRes->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_tempat_terdekat_bulk_sync(): void
    {
        Sanctum::actingAs(Admin::factory()->create());

        $response = $this->postJson('/api/admin/tempat-terdekat/bulk', [
            ['name' => 'Minimarket', 'distance' => '200 meter'],
            ['name' => 'Halte Bus', 'distance' => '500 meter'],
        ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Minimarket')
            ->assertJsonPath('data.0.distance', '200 meter');
    }

    public function test_profil_brand_update_without_id_and_sanitizes_wa_url(): void
    {
        Sanctum::actingAs(Admin::factory()->create());

        ProfilBrand::create([
            'nama_brand' => 'Bale Hong',
            'no_telp' => '081234567890',
            'alamat' => 'Yogyakarta',
        ]);

        $response = $this->postJson('/api/admin/profil-brand', [
            'contacts' => [
                ['name' => 'WhatsApp', 'url' => 'https://wa.me/62882236361771'],
                ['name' => 'Instagram', 'url' => 'https://instagram.com/balehong.stay'],
            ],
            'address' => 'Jl. Tegalsari Raya No. 86',
            'video_1' => 'https://www.tiktok.com/@balehong.stay/video/7123456789012345678',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.no_telp', '62882236361771')
            ->assertJsonPath('data.address', 'Jl. Tegalsari Raya No. 86')
            ->assertJsonPath('data.tiktok_video_ids.0', '7123456789012345678')
            ->assertJsonPath('data.sections.0.id', 'home');
    }

    public function test_galeri_index_filter_with_plural_category(): void
    {
        Galeri::create([
            'foto' => 'galeri/1.jpg',
            'kategori' => 'ambience',
            'width' => 800,
            'height' => 600,
        ]);
        Galeri::create([
            'foto' => 'galeri/2.jpg',
            'kategori' => 'room',
            'width' => 800,
            'height' => 600,
        ]);

        // Filter using FE public filter 'views' which maps to 'ambience'
        $response = $this->getJson('/api/galeri?category=views');
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kategori', 'ambience')
            ->assertJsonPath('data.0.category', 'ambience');
    }
}
