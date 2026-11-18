<?php

namespace App\Models;

use Database\Factories\PeraturanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peraturan extends Model
{
    /** @use HasFactory<PeraturanFactory> */
    use HasFactory;

    protected $table = 'peraturan';

    protected $guarded = [];

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin');
    }
}
