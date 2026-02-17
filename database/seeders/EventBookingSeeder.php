<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class EventBookingSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->count(2)->admin()->create();
        $organizers = User::factory()->count(3)->organizer()->create();
        $customers = User::factory()->count(10)->customer()->create();

        $events = collect();
        for ($i = 0; $i < 5; $i++) {
            $events->push(Event::factory()->create([
                'created_by' => $organizers->random()->id,
            ]));
        }

        $tickets = collect();
        foreach ($events as $event) {
            $tickets = $tickets->merge(
                Ticket::factory()->count(3)->create([
                    'event_id' => $event->id,
                ])
            );
        }

        $remainingByTicket = $tickets->mapWithKeys(
            fn (Ticket $ticket) => [$ticket->id => $ticket->quantity]
        );

        $bookings = collect();
        $attempts = 0;

        while ($bookings->count() < 20 && $attempts < 200) {
            $attempts++;

            $availableTicketIds = $remainingByTicket
                ->filter(fn (int $remaining) => $remaining > 0)
                ->keys();

            if ($availableTicketIds->isEmpty()) {
                break;
            }

            $ticketId = $availableTicketIds->random();
            $ticket = $tickets->firstWhere('id', $ticketId);
            $remaining = $remainingByTicket[$ticketId];
            $maxQuantity = min(5, $remaining);

            $quantity = random_int(1, $maxQuantity);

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

