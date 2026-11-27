<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Server kini hanya menerima link http(s) pada profil brand. Data lama (mis. dari seeder versi awal)
 * dapat berisi domain tanpa skema seperti "instagram.com/balehong"; migrasi ini menambahkan
 * "https://" pada nilai yang jelas berupa domain. Nilai lain (mis. "@balehong") tidak diubah:
 * admin perlu memperbaikinya lewat panel (form akan menandainya).
 */
return new class extends Migration
{
    private const COLUMNS = ['maps_url', 'instagram', 'tiktok', 'video_1', 'video_2', 'video_3'];

    public function up(): void
    {
        DB::table('profil_brand')->orderBy('id')->each(function ($row) {
            $changes = [];

            foreach (self::COLUMNS as $column) {
                $value = $row->{$column} ?? null;

                if (! is_string($value)) {
                    continue;
                }

                $trimmed = trim($value);

                if ($trimmed === '' || preg_match('#^https?://#i', $trimmed)) {
                    continue;
                }

                if (preg_match('#^(www\.)?[a-z0-9][a-z0-9-]*(\.[a-z0-9-]+)*\.[a-z]{2,}(/\S*)?$#i', $trimmed)) {
                    $changes[$column] = 'https://'.$trimmed;
                }
            }

            if ($changes !== []) {
                DB::table('profil_brand')->where('id', $row->id)->update($changes);
            }
        });
    }

    public function down(): void
    {
        // Normalisasi data: tidak dibatalkan.
    }
};
