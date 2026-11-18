<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD', 'password123');

        if (app()->environment('production') && $password === 'password123') {
            throw new \RuntimeException('Set ADMIN_PASSWORD yang kuat sebelum menjalankan seeder di produksi.');
        }

        Admin::create([
            'username' => env('ADMIN_USERNAME', 'admin_balehong'),
            'email' => env('ADMIN_EMAIL', 'admin@balehong.com'),
            'password' => Hash::make($password),
        ]);
    }
}
