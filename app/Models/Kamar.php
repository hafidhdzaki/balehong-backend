<?php

namespace App\Models;

use Database\Factories\KamarFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Kamar extends Model
{
    /** @use HasFactory<KamarFactory> */
    use HasFactory;

    protected $table = 'kamar';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'harga_harian' => 'float',
            'harga_mingguan' => 'float',
            'harga_bulanan' => 'float',
            'kapasitas' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function ($kamar) {
            if (empty($kamar->slug)) {
                $kamar->slug = static::generateUniqueSlug($kamar->nama_kamar);
            }
        });
    }

    public static function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $base = Str::slug($nama);

        if ($base === '') {
            $base = 'kamar';
        }

        $slug = $base;
        $counter = 1;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $counter++;
            $slug = $base.'-'.$counter;
        }

        return $slug;
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }

    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(Fasilitas::class, 'kelola_kamar', 'id_kamar', 'id_fasilitas')
            ->withPivot('id_admin')
            ->withTimestamps();
    }

    public function gambarKamar(): HasMany
    {
        return $this->hasMany(GambarKamar::class, 'id_kamar')->orderBy('urutan');
    }

    public function gambarUtama(): HasMany
    {
        return $this->hasMany(GambarKamar::class, 'id_kamar')
            ->where('is_cover', true)
            ->orderBy('urutan');
    }

    public function getGambarUrlAttribute(): ?string
    {
        if (! $this->gambar) {
            return null;
        }

        return Storage::disk('public')->url($this->gambar);
    }
}
