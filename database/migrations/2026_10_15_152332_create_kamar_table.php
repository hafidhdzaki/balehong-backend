<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kamar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_admin')->nullable()->constrained('admin');
            $table->string('nama_kamar');
            $table->text('deskripsi');
            $table->string('luas');
            $table->integer('kapasitas');
            $table->string('gambar');
            $table->decimal('harga_harian', 12, 2);
            $table->decimal('harga_mingguan', 12, 2);
            $table->decimal('harga_bulanan', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kamar');
    }
};
