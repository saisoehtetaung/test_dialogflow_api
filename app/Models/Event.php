<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'name',
        'short_name',
        'edition',
        'organizer',
        'slug',
        'description',
        'venue',
        'venue_address',
        'opening_hours',
        'contact_phone',
        'contact_email',
        'registration_url',
        'vip_registration_url',
        'seminar_url',
        'expected_exhibitors',
        'expected_products',
        'participating_regions',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function booths(): HasMany
    {
        return $this->hasMany(Booth::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }
}
