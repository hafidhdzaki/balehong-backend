<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Kamar extends Model
{
    /** @use HasFactory<\Database\Factories\KamarFactory> */
    use HasFactory;
    protected $table = 'kamar';
    protected $guarded = [];

    protected static function booted(): void {
        static::creating(function ($kamar) {
            if (empty($kamar->slug)) {
                $kamar->slug = Str::slug($kamar->nama_kamar);
            }
        });
    }

    public function admin(): BelongsTo {
        return $this->belongsTo(Admin::class, 'id_admin');
    }

    public function fasilitas(){
        return $this->belongsToMany(Fasilitas::class, 'kelola_kamar', 'id_kamar', 'id_fasilitas')
                    ->withPivot('id_admin')
                    ->withTimestamps();
    }
}
