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
        Schema::create('profil_brand', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_admin')->nullable()->constrained('admin');
            $table->string('nama_brand');
            $table->string('no_telp');
            $table->text('alamat');
            $table->string('instagram')->nullable();
            $table->string('tiktok')->nullable();
            $table->string('video_1')->nullable();
            $table->string('video_2')->nullable();
            $table->string('video_3')->nullable();
            $table->text('visi')->nullable();
            $table->text('misi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profil_brand');
    }
};
