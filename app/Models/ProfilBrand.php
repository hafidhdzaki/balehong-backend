<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilBrand extends Model
{
    /** @use HasFactory<\Database\Factories\ProfilBrandFactory> */
    use HasFactory;
    protected $table = 'profil_brand';
    protected $guarded = [];

    public function admin(): BelongsTo {
        return $this->belongsTo(Admin::class, 'id_admin');
    }
}
