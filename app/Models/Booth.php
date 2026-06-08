<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booth extends Model
{
    protected $fillable = [
        'event_id',
        'name',
        'code',
        'description',
        'featured_products',
        'floor_zone',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
