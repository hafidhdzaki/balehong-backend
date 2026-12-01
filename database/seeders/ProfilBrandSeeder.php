<?php

namespace Database\Seeders;

use App\Models\ProfilBrand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ProfilBrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $placeholder = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M8AAAMBAQDJ/pLvAAAAAElFTkSuQmCC'
        );

        foreach ([ProfilBrand::DEFAULT_HERO_IMAGE, ProfilBrand::DEFAULT_CERITA_IMAGE] as $path) {
            if (! Storage::disk('public')->exists($path)) {
                Storage::disk('public')->put($path, $placeholder);
            }
        }

        ProfilBrand::create([
            'nama_brand' => 'Bale Hong Homestay',
            'no_telp' => '0822893633191',
            'alamat' => 'Bantul',
            'hero_image' => ProfilBrand::DEFAULT_HERO_IMAGE,
            'cerita_image' => ProfilBrand::DEFAULT_CERITA_IMAGE,
            'instagram' => 'https://instagram.com/balehong',
            'tiktok' => 'https://www.tiktok.com/@balehong',
            'visi' => 'Menyediakan penginapan yang aman dan nyaman bagi wisatawan',
            'misi' => 'menyediakan kamar dengan fasilitas yang lengkap',
        ]);
    }
}
