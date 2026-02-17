<?php

namespace App\Actions\Api\Event;

use App\Models\Event;
use App\Services\EventCacheService;

class StoreEventAction
{
    /**
     * @param array<string, mixed> $validated
     */
    public static function handle(array $validated, int $userId): Event
    {
        $event = Event::query()->create([
            ...$validated,
            'created_by' => $userId,
        ]);

        app(EventCacheService::class)->bumpVersion();

        return $event;
    }
}
