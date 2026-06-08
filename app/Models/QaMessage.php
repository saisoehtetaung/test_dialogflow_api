<?php

namespace App\Models;

use App\Support\ChatResponseCleaner;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QaMessage extends Model
{
    protected $fillable = [
        'event_registration_id',
        'role',
        'content',
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'event_registration_id');
    }

    /**
     * User-facing content — internal Dialogflow context blocks ဖယ်ထားပြီး ပြသည်။
     */
    protected function displayContent(): Attribute
    {
        return Attribute::get(
            fn () => ChatResponseCleaner::stripInternalContext($this->content),
        );
    }
}
