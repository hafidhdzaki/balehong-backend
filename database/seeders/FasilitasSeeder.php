<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use Illuminate\Database\Seeder;

class FasilitasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Fasilitas::create([
            'nama_fasilitas' => 'kasur',
            'slug' => 'kasur',
            'kategori' => 'Umum',
        ]);
    }
}
