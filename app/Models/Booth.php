<?php

namespace App\Models;

use App\Enums\BoothStatus;
use Database\Factories\BoothFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['event_id', 'code', 'name', 'description', 'status'])]
class Booth extends Model
{
    /** @use HasFactory<BoothFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => BoothStatus::class,
        ];
    }

    /** @return BelongsTo<Event, Booth> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
