<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function create(User $user): bool
    {
        return $user->role === UserRole::CUSTOMER;
    }

    public function view(User $user, Booking $booking): bool
    {
        if ($user->role === UserRole::ADMIN) {
            return true;
        }

        return $booking->user_id === $user->id;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id;
    }

    public function pay(User $user, Booking $booking): bool
    {
        if ($user->role === UserRole::ADMIN) {
            return true;
        }

        return $booking->user_id === $user->id;
    }
}

