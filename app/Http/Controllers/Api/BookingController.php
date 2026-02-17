<?php

namespace App\Http\Controllers\Api;

use App\Actions\Api\Booking\CancelBookingAction;
use App\Actions\Api\Booking\ListBookingsAction;
use App\Actions\Api\Booking\StoreBookingAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::query()->findOrFail($id);
        $this->authorize('create', Booking::class);

        $booking = StoreBookingAction::handle(
            $request->user(),
            $ticket,
            (int) $request->validated('quantity')
        );

        return $this->successResponse(
            new BookingResource($booking->load('ticket', 'payments', 'latestPayment')),
            'Booking created successfully.',
            201
        );
    }

    public function index(Request $request): JsonResponse
    {
        $bookings = ListBookingsAction::handle($request->user());

        return $this->successResponse([
            'items' => BookingResource::collection($bookings->getCollection()),
            'pagination' => [
                'current_page' => $bookings->currentPage(),
                'last_page' => $bookings->lastPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
            ],
        ], 'Bookings fetched successfully.');
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $booking = Booking::query()->findOrFail($id);
        $this->authorize('cancel', $booking);

        $booking = CancelBookingAction::handle($booking);

        return $this->successResponse(new BookingResource($booking), 'Booking cancelled successfully.');
    }
}
