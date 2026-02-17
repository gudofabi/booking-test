<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BookingPolicy
{
    public function create(User $user): Response
    {
        return $user->role === UserRole::CUSTOMER
            ? Response::allow()
            : Response::deny('Only customers can create bookings.');
    }

    public function view(User $user, Booking $booking): Response
    {
        if ($user->role === UserRole::ADMIN) {
            return Response::allow();
        }

        return $booking->user_id === $user->id
            ? Response::allow()
            : Response::deny('You can only view your own bookings.');
    }

    public function cancel(User $user, Booking $booking): Response
    {
        return $booking->user_id === $user->id
            ? Response::allow()
            : Response::deny('You can only cancel your own booking.');
    }

    public function pay(User $user, Booking $booking): Response
    {
        if ($user->role === UserRole::ADMIN) {
            return Response::allow();
        }

        return $booking->user_id === $user->id
            ? Response::allow()
            : Response::deny('You can only pay for your own booking.');
    }
}
