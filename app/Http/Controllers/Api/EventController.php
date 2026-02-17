<?php

namespace App\Http\Controllers\Api;

use App\Actions\Api\Event\DeleteEventAction;
use App\Actions\Api\Event\ListEventsAction;
use App\Actions\Api\Event\ShowEventAction;
use App\Actions\Api\Event\StoreEventAction;
use App\Actions\Api\Event\UpdateEventAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\StoreEventRequest;
use App\Http\Requests\Event\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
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

        $events = ListEventsAction::handle($validated);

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
        $event = ShowEventAction::handle($id);

        return $this->successResponse(new EventResource($event), 'Event fetched successfully.');
    }

    public function store(StoreEventRequest $request): JsonResponse
    {
        $this->authorize('create', Event::class);

        $event = StoreEventAction::handle($request->validated(), $request->user()->id);

        return $this->successResponse(new EventResource($event), 'Event created successfully.', 201);
    }

    public function update(UpdateEventRequest $request, int $id): JsonResponse
    {
        $event = Event::query()->findOrFail($id);
        $this->authorize('update', $event);

        $event = UpdateEventAction::handle($event, $request->validated());

        return $this->successResponse(new EventResource($event), 'Event updated successfully.');
    }

    public function destroy(int $id): JsonResponse
    {
        $event = Event::query()->findOrFail($id);
        $this->authorize('delete', $event);

        if (! DeleteEventAction::handle($event)) {
            return $this->errorResponse(
                'Event cannot be deleted because one or more tickets already have bookings.',
                [],
                422
            );
        }

        return $this->successResponse(null, 'Event deleted successfully.');
    }
}
