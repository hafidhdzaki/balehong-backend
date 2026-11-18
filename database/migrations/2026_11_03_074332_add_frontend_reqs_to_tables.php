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
        Schema::table('kamar', function (Blueprint $table) {
            $table->string('jenis_kasur')->nullable();
            $table->enum('status', ['available', 'not_available'])->default('available');
            $table->string('slug')->unique()->nullable();
            $table->string('link_booking')->nullable();
        });

        Schema::table('galeri', function (Blueprint $table) {
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
        });

        Schema::table('profil_brand', function (Blueprint $table) {
            $table->string('hero_title')->nullable();
            $table->text('hero_description')->nullable();
            $table->string('cerita_title')->nullable();
            $table->text('cerita_description')->nullable();
            $table->string('maps_url', 500)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kamar', function (Blueprint $table) {
            $table->dropColumn(['jenis_kasur', 'status', 'slug', 'link_booking']);
        });

        Schema::table('galeri', function (Blueprint $table) {
            $table->dropColumn('width');
            $table->dropColumn('height');
        });

        Schema::table('profil_brand', function (Blueprint $table) {
            $table->dropColumn(['hero_title', 'hero_description', 'cerita_title', 'cerita_description']);
            $table->dropColumn('maps_url');
        });
    }
};
