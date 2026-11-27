<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Keamanan akses: semua rute admin wajib token, dan token admin kedaluwarsa (audit L-08, M-05).
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_admin_route_requires_authentication(): void
    {
        $checked = 0;
        $failures = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (! str_starts_with($uri, 'api/admin/') && $uri !== 'api/user') {
                continue;
            }

            $path = '/'.preg_replace('/\{[^}]+\}/', '1', $uri);

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $status = $this->json($method, $path)->getStatusCode();
                $checked++;

                if ($status !== 401) {
                    $failures[] = "{$method} {$path} => {$status}";
                }
            }
        }

        // Rute baru di bawah api/admin otomatis ikut diperiksa; angka ini menjaga agar loop tidak kosong.
        $this->assertGreaterThan(40, $checked);
        $this->assertSame([], $failures, 'Rute admin yang bisa diakses tanpa token');
    }

    public function test_public_read_endpoints_remain_open(): void
    {
        foreach (['/api/kamar', '/api/rooms', '/api/galeri', '/api/faq', '/api/fasilitas', '/api/peraturan', '/api/profil-brand', '/api/tempat-terdekat', '/api/ulasan', '/api/reviews'] as $path) {
            $this->getJson($path)->assertOk();
        }
    }

    public function test_login_token_has_an_expiry_matching_config(): void
    {
        config(['sanctum.expiration' => 480]);
        Admin::factory()->create(['username' => 'admin_exp', 'password' => Hash::make('secret123')]);

        $this->postJson('/api/login', ['username' => 'admin_exp', 'password' => 'secret123'])->assertOk();

        $token = PersonalAccessToken::firstOrFail();
        $this->assertNotNull($token->expires_at, 'Token admin tidak boleh berlaku selamanya');
        $this->assertEqualsWithDelta(480 * 60, now()->diffInSeconds($token->expires_at, false), 60);
    }

    public function test_expired_token_is_rejected_and_valid_token_is_accepted(): void
    {
        $admin = Admin::factory()->create();

        $expired = $admin->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
        $valid = $admin->createToken('valid', ['*'], now()->addHour())->plainTextToken;

        $this->withToken($expired)->getJson('/api/admin/me')->assertUnauthorized();

        // Guard Sanctum meng-cache user per-proses; reset agar request kedua dievaluasi ulang.
        $this->app['auth']->forgetGuards();

        $this->withToken($valid)->getJson('/api/admin/me')->assertOk();
    }

    public function test_token_older_than_configured_expiration_is_rejected_even_without_expires_at(): void
    {
        config(['sanctum.expiration' => 60]);
        $admin = Admin::factory()->create();

        $plain = $admin->createToken('lama')->plainTextToken; // expires_at = NULL
        PersonalAccessToken::query()->update(['created_at' => now()->subMinutes(61)]);

        $this->withToken($plain)->getJson('/api/admin/me')->assertUnauthorized();
    }

    public function test_login_is_throttled_after_repeated_attempts(): void
    {
        Admin::factory()->create(['username' => 'admin_thr', 'password' => Hash::make('secret123')]);

        $statuses = [];
        for ($i = 0; $i < 7; $i++) {
            $statuses[] = $this->postJson('/api/login', ['username' => 'admin_thr', 'password' => 'salah'])->getStatusCode();
        }

        $this->assertContains(429, $statuses);
    }
}
