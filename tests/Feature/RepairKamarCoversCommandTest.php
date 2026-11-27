<?php

namespace Tests\Feature;

use App\Models\Kamar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RepairKamarCoversCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function room(string $legacyCover, array $images): Kamar
    {
        $kamar = Kamar::factory()->create(['gambar' => $legacyCover]);

        foreach ($images as $i => [$path, $isCover]) {
            Storage::disk('public')->put($path, 'x');
            $kamar->gambarKamar()->create(['path' => $path, 'is_cover' => $isCover, 'urutan' => $i]);
        }

        return $kamar;
    }

    public function test_it_sets_a_cover_when_none_exists_and_syncs_the_legacy_column(): void
    {
        $kamar = $this->room('kamar/stale.jpg', [['kamar/a.jpg', false], ['kamar/b.jpg', false]]);

        $this->artisan('kamar:repair-covers')->assertSuccessful();

        $this->assertSame(['kamar/a.jpg'], $kamar->gambarKamar()->where('is_cover', true)->pluck('path')->all());
        $this->assertSame('kamar/a.jpg', $kamar->fresh()->gambar);
    }

    public function test_it_reduces_multiple_covers_to_one(): void
    {
        $kamar = $this->room('kamar/b.jpg', [['kamar/a.jpg', true], ['kamar/b.jpg', true]]);

        $this->artisan('kamar:repair-covers')->assertSuccessful();

        $this->assertSame(1, $kamar->gambarKamar()->where('is_cover', true)->count());
        $this->assertSame($kamar->gambarKamar()->where('is_cover', true)->value('path'), $kamar->fresh()->gambar);
    }

    public function test_dry_run_changes_nothing(): void
    {
        $kamar = $this->room('kamar/stale.jpg', [['kamar/a.jpg', false]]);

        $this->artisan('kamar:repair-covers --dry-run')->assertSuccessful();

        $this->assertSame(0, $kamar->gambarKamar()->where('is_cover', true)->count());
        $this->assertSame('kamar/stale.jpg', $kamar->fresh()->gambar);
    }

    public function test_it_leaves_consistent_rooms_alone(): void
    {
        $kamar = $this->room('kamar/a.jpg', [['kamar/a.jpg', true], ['kamar/b.jpg', false]]);
        $updatedAt = $kamar->fresh()->updated_at;

        $this->artisan('kamar:repair-covers')
            ->expectsOutputToContain('Sampul diperbaiki: 0')
            ->assertSuccessful();

        $this->assertEquals($updatedAt, $kamar->fresh()->updated_at);
    }

    public function test_it_reports_rooms_whose_cover_file_is_missing(): void
    {
        $this->room('kamar/gone.jpg', [])->update(['nama_kamar' => 'Kamar Hilang']);

        $this->artisan('kamar:repair-covers')
            ->expectsOutputToContain('Kamar Hilang')
            ->assertSuccessful();
    }
}
