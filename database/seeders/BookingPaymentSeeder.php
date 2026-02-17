<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookingPaymentSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $customers = User::query()->where('role', 'customer')->get();
        $tickets = Ticket::query()->get();

        if ($customers->isEmpty() || $tickets->isEmpty()) {
            return;
        }

        $remainingByTicket = $tickets->mapWithKeys(
            fn (Ticket $ticket) => [$ticket->id => $ticket->quantity]
        );

        $bookings = collect();
        $attempts = 0;

        while ($bookings->count() < 20 && $attempts < 300) {
            $attempts++;

            $availableTicketIds = $remainingByTicket
                ->filter(fn (int $remaining) => $remaining > 0)
                ->keys();

            if ($availableTicketIds->isEmpty()) {
                break;
            }

            $ticketId = $availableTicketIds->random();
            $remaining = $remainingByTicket[$ticketId];
            $quantity = random_int(1, min(5, $remaining));

            $booking = Booking::factory()->create([
                'user_id' => $customers->random()->id,
                'ticket_id' => $ticketId,
                'quantity' => $quantity,
                'status' => fake()->randomElement([
                    BookingStatus::PENDING,
                    BookingStatus::CONFIRMED,
                    BookingStatus::CANCELLED,
                ]),
            ]);

            $bookings->push($booking);
            $remainingByTicket[$ticketId] = $remaining - $quantity;
        }

        $bookings
            ->shuffle()
            ->take((int) floor($bookings->count() * 0.7))
            ->each(function (Booking $booking) use ($tickets): void {
                $ticket = $tickets->firstWhere('id', $booking->ticket_id);

                if (! $ticket) {
                    return;
                }

                Payment::factory()->create([
                    'booking_id' => $booking->id,
                    'amount' => $ticket->price * $booking->quantity,
                    'status' => fake()->randomElement([
                        PaymentStatus::SUCCESS,
                        PaymentStatus::FAILED,
                    ]),
                ]);
            });
    }
}

