<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->count(2)->admin()->create();
        User::factory()->count(3)->organizer()->create();
        User::factory()->count(10)->customer()->create();
    }
}

