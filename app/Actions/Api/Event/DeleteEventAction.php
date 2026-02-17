<?php

namespace App\Actions\Api\Event;

use App\Models\Event;
use App\Services\EventCacheService;
use Illuminate\Database\QueryException;

class DeleteEventAction
{
    public static function handle(Event $event): bool
    {
        if ($event->tickets()->whereHas('bookings')->exists()) {
            return false;
        }

        try {
            $event->delete();
        } catch (QueryException $exception) {
            if (self::isDeleteBlockedByBookingConstraint($exception)) {
                return false;
            }

            throw $exception;
        }

        app(EventCacheService::class)->bumpVersion();

        return true;
    }

    private static function isDeleteBlockedByBookingConstraint(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;
        $message = $exception->getMessage();

        return $sqlState === '23000'
            && (int) $driverCode === 1451
            && str_contains($message, 'bookings_ticket_id_foreign');
    }
}
