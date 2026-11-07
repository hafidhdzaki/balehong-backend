<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Kamar;

class KamarSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Kamar::create([
            'nama_kamar'    => 'Kamar Arjuna 213',
            'slug'          => 'kamar-arjuna-213',
            'deskripsi'     => 'Kamar Deluxe yang di lengkapi dengan berbagai furniture lengkap serta kamar mandi dalam',
            'luas'          => '2x3',
            'kapasitas'     => 2,
            'gambar'        => 'Arjuna213.jpg',
            'harga_harian'  => 75000,
            'harga_mingguan' => 245000,
            'harga_bulanan' => 2100000,
            'jenis_kasur'   => 'Single Bed',
            'status'        => 'available',
            'link_booking'  => 'https://wa.me/62822893633191'
        ]);
    }
}
