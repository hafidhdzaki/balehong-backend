<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ulasan extends Model
{
    /** @use HasFactory<\Database\Factories\ReviewFactory> */
    use HasFactory;
    use SoftDeletes;
    protected $table = 'ulasan';
    protected $guarded = [];

    public function admin(): BelongsTo {
        return $this->belongsTo(Admin::class, 'id_admin');
    }
}
