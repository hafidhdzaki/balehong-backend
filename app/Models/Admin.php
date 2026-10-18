<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class Admin extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\AdminFactory> */
    use HasFactory, HasApiTokens;
    protected $table = 'admin';
    protected $guarded = [];

    public function faq(): HasMany{
        return $this->hasMany(FAQ::class, 'id_admin');
    }

    public function fasilitas(): HasMany{
        return $this->hasMany(Fasilitas::class, 'id_admin');
    }

    public function galeri(): HasMany{
        return $this->hasMany(Galeri::class, 'id_admin');
    }

    public function kamar(): HasMany{
        return $this->hasMany(Kamar::class, 'id_admin');
    }

    public function peraturan(): HasMany{
        return $this->hasMany(Peraturan::class, 'id_admin');
    }

    public function profil_brand(): HasMany{
        return $this->hasMany(ProfilBrand::class, 'id_admin');
    }

    public function ulasan(): HasMany{
        return $this->hasMany(Ulasan::class, 'id_admin');
    }
}
