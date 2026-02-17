<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $organizers = User::query()->where('role', 'organizer')->get();

        if ($organizers->isEmpty()) {
            return;
        }

        for ($i = 0; $i < 5; $i++) {
            Event::factory()->create([
                'created_by' => $organizers->random()->id,
            ]);
        }
    }
}

