<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\EventCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    public function __construct(private readonly EventCacheService $eventCacheService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'location' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $cacheKey = $this->eventCacheService->cacheKey($validated);
        $events = Cache::remember($cacheKey, 300, function () use ($validated) {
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

        return $this->successResponse([
            'items' => EventResource::collection($events->getCollection()),
            'pagination' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ],
        ], 'Events fetched successfully.');
    }

    public function show(int $id): JsonResponse
    {
        $event = Event::query()->with('tickets')->findOrFail($id);
        $event->load('tickets');

        return $this->successResponse(new EventResource($event), 'Event fetched successfully.');
    }

    public function store(StoreEventRequest $request): JsonResponse
    {
        $this->authorize('create', Event::class);

        $event = Event::query()->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $this->eventCacheService->bumpVersion();

        return $this->successResponse(new EventResource($event), 'Event created successfully.', 201);
    }

    public function update(UpdateEventRequest $request, int $id): JsonResponse
    {
        $event = Event::query()->findOrFail($id);
        $this->authorize('update', $event);

        $event->update($request->validated());
        $event->refresh();
        $this->eventCacheService->bumpVersion();

        return $this->successResponse(new EventResource($event), 'Event updated successfully.');
    }

    public function destroy(int $id): JsonResponse
    {
        $event = Event::query()->findOrFail($id);
        $this->authorize('delete', $event);

        $event->delete();
        $this->eventCacheService->bumpVersion();

        return $this->successResponse(null, 'Event deleted successfully.');
    }
}
