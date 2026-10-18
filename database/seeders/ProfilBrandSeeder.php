<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ProfilBrand;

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
            'instagram' => 'instagram.com/balehong',
            'tiktok' => 'tiktok.com/balehong',
            'visi' => 'Menyediakan penginapan yang aman dan nyaman bagi wisatawan',
            'misi' => 'menyediakan kamar dengan fasilitas yang lengkap',
        ]);
    }
}
