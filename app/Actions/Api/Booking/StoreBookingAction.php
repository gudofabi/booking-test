<?php

namespace App\Actions\Api\Booking;

use App\Models\Booking;
use App\Models\Ticket;
use App\Models\User;
use App\Services\BookingService;

class StoreBookingAction
{
    public static function handle(User $user, Ticket $ticket, int $quantity): Booking
    {
        return app(BookingService::class)->createBooking($user, $ticket, $quantity);
    }
}
