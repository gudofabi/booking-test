<?php

namespace App\Http\Middleware;

use App\Enums\BookingStatus;
use App\Models\Ticket;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreventOversellingAndDoubleBooking
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): JsonResponse|\Symfony\Component\HttpFoundation\Response
    {
        $ticketId = $request->route('id');
        $quantity = (int) $request->input('quantity', 1);

        $ticket = Ticket::query()->find($ticketId);
        if (! $ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket not found.',
                'errors' => [],
            ], 404);
        }

        $user = $request->user();
        if ($user) {
            $hasExistingBooking = $ticket->bookings()
                ->where('user_id', $user->id)
                ->whereIn('status', [BookingStatus::PENDING, BookingStatus::CONFIRMED])
                ->exists();

            if ($hasExistingBooking) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active booking for this ticket.',
                    'errors' => [],
                ], 422);
            }
        }

        $bookedQty = (int) $ticket->bookings()
            ->whereIn('status', [BookingStatus::PENDING, BookingStatus::CONFIRMED])
            ->sum('quantity');

        $remainingQty = $ticket->quantity - $bookedQty;
        if ($quantity > $remainingQty) {
            return response()->json([
                'success' => false,
                'message' => 'Requested quantity exceeds ticket availability.',
                'errors' => [
                    'quantity' => ["Only {$remainingQty} ticket(s) available."],
                ],
            ], 422);
        }

        return $next($request);
    }
}

