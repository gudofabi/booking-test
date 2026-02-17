<?php

namespace App\Actions\Api\Event;

use App\Models\Event;
use App\Services\EventCacheService;

class UpdateEventAction
{
    /**
     * @param array<string, mixed> $validated
     */
    public static function handle(Event $event, array $validated): Event
    {
        $event->update($validated);
        $event->refresh();
        app(EventCacheService::class)->bumpVersion();

        return $event;
    }
}
