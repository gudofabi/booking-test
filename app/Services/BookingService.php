<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function createBooking(User $user, Ticket $ticket, int $quantity): Booking
    {
        return DB::transaction(function () use ($user, $ticket, $quantity): Booking {
            return Booking::query()->create([
                'user_id' => $user->id,
                'ticket_id' => $ticket->id,
                'quantity' => $quantity,
                'status' => BookingStatus::PENDING,
            ]);
        });
    }

    public function cancelBooking(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking): Booking {
            $booking->update(['status' => BookingStatus::CANCELLED]);

            return $booking->refresh();
        });
    }
}

