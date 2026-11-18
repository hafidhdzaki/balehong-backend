<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GambarKamar extends Model
{
    use HasFactory;

    protected $table = 'gambar_kamar';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_cover' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'id_kamar');
    }
}
