<?php

namespace App\Http\Controllers\Api;

use App\Actions\Api\Ticket\DeleteTicketAction;
use App\Actions\Api\Ticket\StoreTicketAction;
use App\Actions\Api\Ticket\UpdateTicketAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{
    public function store(StoreTicketRequest $request, int $event_id): JsonResponse
    {
        $event = Event::query()->findOrFail($event_id);
        $this->authorize('create', [Ticket::class, $event]);

        $ticket = StoreTicketAction::handle($event, $request->validated());

        return $this->successResponse(new TicketResource($ticket), 'Ticket created successfully.', 201);
    }

    public function update(UpdateTicketRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::query()->findOrFail($id);
        $this->authorize('update', $ticket);

        $ticket = UpdateTicketAction::handle($ticket, $request->validated());

        return $this->successResponse(new TicketResource($ticket), 'Ticket updated successfully.');
    }

    public function destroy(int $id): JsonResponse
    {
        $ticket = Ticket::query()->findOrFail($id);
        $this->authorize('delete', $ticket);

        if (! DeleteTicketAction::handle($ticket)) {
            return $this->errorResponse('Ticket cannot be deleted because bookings already exist.', [], 422);
        }

        return $this->successResponse(null, 'Ticket deleted successfully.');
    }
}
