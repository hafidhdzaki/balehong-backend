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
        Schema::create('kelola_kamar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_admin')->nullable()->constrained('admin');
            $table->foreignId('id_kamar')->constrained('kamar')->onDelete('cascade');
            $table->foreignId('id_fasilitas')->constrained('fasilitas')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelola_kamar');
    }
};
