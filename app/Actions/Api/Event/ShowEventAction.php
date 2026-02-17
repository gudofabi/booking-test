<?php

namespace App\Actions\Api\Event;

use App\Models\Event;

class ShowEventAction
{
    public static function handle(int $id): Event
    {
        return Event::query()->with('tickets')->findOrFail($id);
    }
}
