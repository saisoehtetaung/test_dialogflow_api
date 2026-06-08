<?php

namespace App\Dao;

use App\Models\Booth;
use Illuminate\Database\Eloquent\Collection;

class BoothDao
{
    /**
     * @return Collection<int, Booth>
     */
    public function listByEvent(int $eventId): Collection
    {
        return Booth::query()
            ->where('event_id', $eventId)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Booth>
     */
    public function searchByEvent(int $eventId, string $query): Collection
    {
        $needle = trim($query);

        if ($needle === '') {
            return new Collection;
        }

        $like = '%'.$needle.'%';

        return Booth::query()
            ->where('event_id', $eventId)
            ->where(function ($builder) use ($like) {
                $builder
                    ->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('floor_zone', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('featured_products', 'like', $like);
            })
            ->orderBy('name')
            ->get();
    }
}
