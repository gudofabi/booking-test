<?php

namespace App\Actions\Api\Booking;

use App\Models\Booking;
use App\Services\BookingService;

class CancelBookingAction
{
    public static function handle(Booking $booking): Booking
    {
        return app(BookingService::class)->cancelBooking($booking);
    }
}
