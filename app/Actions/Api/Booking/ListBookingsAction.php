<?php

namespace App\Actions\Api\Booking;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListBookingsAction
{
    public static function handle(User $user): LengthAwarePaginator
    {
        $query = Booking::query()->with(['ticket.event', 'payments', 'latestPayment'])->latest();

        if ($user->role !== UserRole::ADMIN) {
            $query->where('user_id', $user->id);
        }

        return $query->paginate(15);
    }
}
