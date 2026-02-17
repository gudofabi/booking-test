<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Event;
use App\Models\Ticket;
use App\Services\EventCacheService;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{
    public function __construct(private readonly EventCacheService $eventCacheService)
    {
    }

    public function store(StoreTicketRequest $request, int $event_id): JsonResponse
    {
        $event = Event::query()->findOrFail($event_id);
        $this->authorize('create', [Ticket::class, $event]);

        $ticket = $event->tickets()->create($request->validated());
        $this->eventCacheService->bumpVersion();

        return $this->successResponse(new TicketResource($ticket), 'Ticket created successfully.', 201);
    }

    public function update(UpdateTicketRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::query()->findOrFail($id);
        $this->authorize('update', $ticket);

        $ticket->update($request->validated());
        $ticket->refresh();
        $this->eventCacheService->bumpVersion();

        return $this->successResponse(new TicketResource($ticket), 'Ticket updated successfully.');
    }

    public function destroy(int $id): JsonResponse
    {
        $ticket = Ticket::query()->findOrFail($id);
        $this->authorize('delete', $ticket);

        if ($ticket->bookings()->exists()) {
            return $this->errorResponse('Ticket cannot be deleted because bookings already exist.', [], 422);
        }

        $ticket->delete();
        $this->eventCacheService->bumpVersion();

        return $this->successResponse(null, 'Ticket deleted successfully.');
    }
}
