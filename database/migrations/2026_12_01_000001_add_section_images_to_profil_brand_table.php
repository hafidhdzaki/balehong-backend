<?php

use App\Models\ProfilBrand;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_brand', function (Blueprint $table) {
            $table->string('hero_image')
                ->default(ProfilBrand::DEFAULT_HERO_IMAGE)
                ->after('hero_description');
            $table->string('cerita_image')
                ->default(ProfilBrand::DEFAULT_CERITA_IMAGE)
                ->after('cerita_description');
        });
    }

    public function down(): void
    {
        Schema::table('profil_brand', function (Blueprint $table) {
            $table->dropColumn(['hero_image', 'cerita_image']);
        });
    }
};
