<?php

namespace App\Actions\Api\Ticket;

use App\Models\Ticket;
use App\Services\EventCacheService;

class DeleteTicketAction
{
    public static function handle(Ticket $ticket): bool
    {
        if ($ticket->bookings()->exists()) {
            return false;
        }

        $ticket->delete();
        app(EventCacheService::class)->bumpVersion();

        return true;
    }
}
