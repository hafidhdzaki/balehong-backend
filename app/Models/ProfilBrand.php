<?php

namespace App\Models;

use Database\Factories\ProfilBrandFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilBrand extends Model
{
    /** @use HasFactory<ProfilBrandFactory> */
    use HasFactory;

    public const DEFAULT_HERO_IMAGE = 'profil/home-default.png';

    public const DEFAULT_CERITA_IMAGE = 'profil/about-default.png';

    protected $table = 'profil_brand';

    protected $guarded = [];

    public static function isDefaultImage(?string $path): bool
    {
        return in_array($path, [self::DEFAULT_HERO_IMAGE, self::DEFAULT_CERITA_IMAGE], true);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }
}
