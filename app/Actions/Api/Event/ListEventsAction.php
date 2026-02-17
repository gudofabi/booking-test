<?php

namespace App\Actions\Api\Event;

use App\Models\Event;
use App\Services\EventCacheService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class ListEventsAction
{
    /**
     * @param array<string, mixed> $validated
     */
    public static function handle(array $validated): LengthAwarePaginator
    {
        $eventCacheService = app(EventCacheService::class);
        $cacheKey = $eventCacheService->cacheKey($validated);

        return Cache::remember($cacheKey, 300, function () use ($validated) {
            $query = Event::query()
                ->with('tickets')
                ->searchByTitle($validated['search'] ?? null)
                ->filterByDate($validated['date_from'] ?? null, $validated['date_to'] ?? null)
                ->when(
                    isset($validated['location']),
                    fn ($builder) => $builder->where('location', 'like', '%'.$validated['location'].'%')
                )
                ->orderBy('date');

            return $query->paginate($validated['per_page'] ?? 15);
        });
    }
}
