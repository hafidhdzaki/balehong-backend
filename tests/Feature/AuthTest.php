<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_and_hides_password(): void
    {
        Admin::factory()->create([
            'username' => 'admin_test',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/login', [
            'username' => 'admin_test',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login Berhasil!')
            ->assertJsonMissingPath('admin.password');

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_change_password_revokes_other_tokens(): void
    {
        $admin = Admin::factory()->create([
            'password' => Hash::make('oldpassword'),
        ]);

        $admin->createToken('other');

        $current = $admin->createToken('current');

        $response = $this->withHeader('Authorization', 'Bearer '.$current->plainTextToken)
            ->putJson('/api/admin/ganti-password', [
                'password_lama' => 'oldpassword',
                'password_baru' => 'newpassword123',
                'password_baru_confirmation' => 'newpassword123',
            ]);

        $response->assertOk();
        $this->assertSame(1, $admin->tokens()->count());
    }
}
