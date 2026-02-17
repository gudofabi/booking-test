<?php

namespace App\Actions\Api\Ticket;

use App\Models\Ticket;
use App\Services\EventCacheService;

class UpdateTicketAction
{
    /**
     * @param array<string, mixed> $validated
     */
    public static function handle(Ticket $ticket, array $validated): Ticket
    {
        $ticket->update($validated);
        $ticket->refresh();
        app(EventCacheService::class)->bumpVersion();

        return $ticket;
    }
}
