<?php

namespace App\Actions\Api\Payment;

use App\Enums\BookingStatus;
use App\Models\Booking;

class CheckBookingPayableAction
{
    public const BLOCKED_CANCELLED = 'cancelled';

    public const BLOCKED_CONFIRMED = 'confirmed';

    public static function handle(Booking $booking): string|null
    {
        if ($booking->status === BookingStatus::CANCELLED) {
            return self::BLOCKED_CANCELLED;
        }

        if ($booking->status === BookingStatus::CONFIRMED) {
            return self::BLOCKED_CONFIRMED;
        }

        return null;
    }
}
