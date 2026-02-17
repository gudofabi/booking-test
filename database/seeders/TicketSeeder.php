<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $events = Event::query()->get();

        if ($events->isEmpty()) {
            return;
        }

        foreach ($events as $event) {
            Ticket::factory()->count(3)->create([
                'event_id' => $event->id,
            ]);
        }
    }
}

