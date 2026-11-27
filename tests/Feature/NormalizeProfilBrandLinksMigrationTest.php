<?php

namespace Tests\Feature;

use App\Models\ProfilBrand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NormalizeProfilBrandLinksMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_adds_https_to_bare_domains_and_leaves_other_values_alone(): void
    {
        $profil = ProfilBrand::factory()->create([
            'instagram' => 'instagram.com/balehong',
            'tiktok' => '@balehong',
            'maps_url' => 'https://maps.google.com/?q=ok',
            'video_1' => 'www.tiktok.com/@balehong/video/7123456789012345678',
            'video_2' => null,
            'video_3' => '',
        ]);

        (require database_path('migrations/2026_11_26_000001_normalize_profil_brand_links.php'))->up();

        $profil->refresh();
        $this->assertSame('https://instagram.com/balehong', $profil->instagram);
        $this->assertSame('@balehong', $profil->tiktok);
        $this->assertSame('https://maps.google.com/?q=ok', $profil->maps_url);
        $this->assertSame('https://www.tiktok.com/@balehong/video/7123456789012345678', $profil->video_1);
        $this->assertNull($profil->video_2);
    }

    public function test_seeded_profile_passes_the_current_validation_rules(): void
    {
        $this->seed(\Database\Seeders\ProfilBrandSeeder::class);

        $profil = ProfilBrand::firstOrFail();

        foreach (['instagram', 'tiktok'] as $field) {
            $this->assertMatchesRegularExpression('#^https?://#', $profil->{$field}, "{$field} hasil seeder harus http(s)");
        }
    }
}
