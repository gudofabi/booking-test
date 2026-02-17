<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => fake()->randomElement(['VIP', 'Standard', 'Early Bird', 'Backstage']),
            'price' => fake()->randomFloat(2, 10, 500),
            'quantity' => fake()->numberBetween(20, 200),
            'event_id' => Event::factory(),
        ];
    }
}

