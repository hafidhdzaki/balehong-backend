<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peraturan extends Model
{
    /** @use HasFactory<\Database\Factories\PeraturanFactory> */
    use HasFactory;
    protected $table = 'peraturan';
    protected $guarded = [];

    public function admin(): BelongsTo {
        return $this->belongsTo(Admin::class, 'id_admin');
    }
}
