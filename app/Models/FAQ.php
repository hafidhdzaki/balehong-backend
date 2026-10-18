<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FAQ extends Model
{
    /** @use HasFactory<\Database\Factories\FAQFactory> */
    use HasFactory;
    protected $table = 'faq';
    protected $guarded = [];

    public function admin(): BelongsTo {
        return $this->belongsTo(Admin::class, 'id_admin');
    }
}
