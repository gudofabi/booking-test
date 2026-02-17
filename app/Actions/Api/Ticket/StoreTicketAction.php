<?php

namespace App\Actions\Api\Ticket;

use App\Models\Event;
use App\Models\Ticket;
use App\Services\EventCacheService;

class StoreTicketAction
{
    /**
     * @param array<string, mixed> $validated
     */
    public static function handle(Event $event, array $validated): Ticket
    {
        $ticket = $event->tickets()->create($validated);
        app(EventCacheService::class)->bumpVersion();

        return $ticket;
    }
}
