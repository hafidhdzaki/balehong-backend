<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kamar', function (Blueprint $table) {
            $table->string('link_traveloka', 500)->nullable()->after('link_booking');
            $table->string('link_agoda', 500)->nullable()->after('link_traveloka');
            $table->string('link_tiketcom', 500)->nullable()->after('link_agoda');
        });
    }

    public function down(): void
    {
        Schema::table('kamar', function (Blueprint $table) {
            $table->dropColumn(['link_traveloka', 'link_agoda', 'link_tiketcom']);
        });
    }
};
