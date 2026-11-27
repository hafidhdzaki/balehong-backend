<?php

namespace Database\Seeders;

use App\Models\ProfilBrand;
use Illuminate\Database\Seeder;

class ProfilBrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ProfilBrand::create([
            'nama_brand' => 'Bale Hong Homestay',
            'no_telp' => '0822893633191',
            'alamat' => 'Bantul',
            'instagram' => 'https://instagram.com/balehong',
            'tiktok' => 'https://www.tiktok.com/@balehong',
            'visi' => 'Menyediakan penginapan yang aman dan nyaman bagi wisatawan',
            'misi' => 'menyediakan kamar dengan fasilitas yang lengkap',
        ]);
    }
}
