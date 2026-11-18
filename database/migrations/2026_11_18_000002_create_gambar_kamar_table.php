<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gambar_kamar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kamar')->constrained('kamar')->onDelete('cascade');
            $table->string('path');
            $table->boolean('is_cover')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['id_kamar', 'is_cover']);
        });

        $now = now();

        DB::table('kamar')
            ->whereNotNull('gambar')
            ->where('gambar', '!=', '')
            ->orderBy('id')
            ->each(function ($kamar) use ($now) {
                DB::table('gambar_kamar')->insert([
                    'id_kamar' => $kamar->id,
                    'path' => $kamar->gambar,
                    'is_cover' => true,
                    'urutan' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('gambar_kamar');
    }
};
