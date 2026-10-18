<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Galeri extends Model
{
    /** @use HasFactory<\Database\Factories\GaleriFactory> */
    use HasFactory;
    protected $table = 'galeri';
    protected $guarded = [];

    public function admin(): BelongsTo {
        return $this->belongsTo(Admin::class, 'id_admin');
    }
}
