<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ProfilBrand;
use Database\Seeders\ProfilBrandSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\CreatesTestImages;
use Tests\TestCase;

class ProfilBrandImageTest extends TestCase
{
    use CreatesTestImages;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_unused_users_and_password_reset_tokens_tables_are_dropped(): void
    {
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('password_reset_tokens'));
        $this->assertTrue(Schema::hasTable('admin'));
    }

    public function test_profil_brand_always_exposes_distinct_default_home_and_about_images(): void
    {
        $this->seed(ProfilBrandSeeder::class);

        $response = $this->getJson('/api/profil-brand');

        $response->assertOk()
            ->assertJsonPath('data.hero_image', ProfilBrand::DEFAULT_HERO_IMAGE)
            ->assertJsonPath('data.cerita_image', ProfilBrand::DEFAULT_CERITA_IMAGE)
            ->assertJsonPath('data.sections.0.id', 'home')
            ->assertJsonPath('data.sections.1.id', 'about');

        $this->assertNotSame(
            $response->json('data.hero_image'),
            $response->json('data.cerita_image')
        );
        $this->assertNotEmpty($response->json('data.sections.0.image'));
        $this->assertNotEmpty($response->json('data.sections.1.image'));
        Storage::disk('public')->assertExists(ProfilBrand::DEFAULT_HERO_IMAGE);
        Storage::disk('public')->assertExists(ProfilBrand::DEFAULT_CERITA_IMAGE);
    }

    public function test_admin_can_replace_home_and_about_images_independently_and_old_files_are_deleted(): void
    {
        Sanctum::actingAs(Admin::factory()->create());
        $profil = ProfilBrand::factory()->create();

        $firstHero = $this->post('/api/admin/profil-brand', [
            '_method' => 'PUT',
            'hero_image' => $this->fakeImage('home-1.png'),
        ], ['Accept' => 'application/json']);

        $firstHero->assertOk();
        $heroPath1 = $firstHero->json('data.hero_image');
        $this->assertNotSame(ProfilBrand::DEFAULT_HERO_IMAGE, $heroPath1);
        $this->assertSame(ProfilBrand::DEFAULT_CERITA_IMAGE, $firstHero->json('data.cerita_image'));
        Storage::disk('public')->assertExists($heroPath1);

        // Replace About image via alias without touching Home image
        $aboutUpdate = $this->post('/api/admin/profil-brand', [
            'aboutImage' => $this->fakeImage('about-1.png'),
        ], ['Accept' => 'application/json']);

        $aboutUpdate->assertOk();
        $aboutPath1 = $aboutUpdate->json('data.cerita_image');
        $this->assertSame($heroPath1, $aboutUpdate->json('data.hero_image'));
        $this->assertNotSame($heroPath1, $aboutPath1);
        Storage::disk('public')->assertExists($heroPath1);
        Storage::disk('public')->assertExists($aboutPath1);

        // Replace Home image again -> first uploaded home image must be removed
        $secondHero = $this->post("/api/admin/profil-brand/{$profil->id}", [
            '_method' => 'PUT',
            'homeImage' => $this->fakeImage('home-2.png'),
        ], ['Accept' => 'application/json']);

        $secondHero->assertOk();
        $heroPath2 = $secondHero->json('data.hero_image');
        $this->assertNotSame($heroPath1, $heroPath2);
        Storage::disk('public')->assertMissing($heroPath1);
        Storage::disk('public')->assertExists($heroPath2);
        Storage::disk('public')->assertExists($aboutPath1);
    }

    public function test_clearing_hero_or_cerita_image_is_rejected(): void
    {
        Sanctum::actingAs(Admin::factory()->create());
        $profil = ProfilBrand::factory()->create();

        $this->putJson('/api/admin/profil-brand', ['hero_image' => null])
            ->assertStatus(422)
            ->assertJsonValidationErrors('hero_image');

        $this->putJson('/api/admin/profil-brand', ['cerita_image' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('cerita_image');

        $this->assertSame(ProfilBrand::DEFAULT_HERO_IMAGE, $profil->fresh()->hero_image);
        $this->assertSame(ProfilBrand::DEFAULT_CERITA_IMAGE, $profil->fresh()->cerita_image);
    }

    public function test_malformed_contacts_or_sections_and_failed_validation_do_not_crash_or_insert(): void
    {
        Sanctum::actingAs(Admin::factory()->create());

        $this->putJson('/api/admin/profil-brand', [
            'contacts' => ['bukan-array'],
            'sections' => ['bukan-array'],
            'maps_url' => 'javascript:alert(1)',
        ])->assertStatus(422)->assertJsonValidationErrors('maps_url');

        $this->assertSame(0, ProfilBrand::count());
    }
}
