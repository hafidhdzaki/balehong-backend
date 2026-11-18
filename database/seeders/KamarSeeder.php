<?php

namespace Database\Seeders;

use App\Models\Kamar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class KamarSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kamar = Kamar::create([
            'nama_kamar' => 'Kamar Arjuna 213',
            'slug' => 'kamar-arjuna-213',
            'deskripsi' => 'Kamar Deluxe yang di lengkapi dengan berbagai furniture lengkap serta kamar mandi dalam',
            'luas' => '2x3',
            'kapasitas' => 2,
            'gambar' => 'kamar/Arjuna213.jpg',
            'harga_harian' => 75000,
            'harga_mingguan' => 245000,
            'harga_bulanan' => 2100000,
            'jenis_kasur' => 'Single Bed',
            'status' => 'available',
            'link_booking' => 'https://wa.me/62822893633191',
            'link_traveloka' => null,
            'link_agoda' => null,
            'link_tiketcom' => null,
        ]);

        $path = 'kamar/Arjuna213.jpg';

        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M8AAAMBAQDJ/pLvAAAAAElFTkSuQmCC'
            ));
        }

        $kamar->gambarKamar()->create([
            'path' => $path,
            'is_cover' => true,
            'urutan' => 0,
        ]);
    }
}
