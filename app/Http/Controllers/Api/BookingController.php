<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Ticket;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function store(StoreBookingRequest $request, int $id): JsonResponse
    {
        $ticket = Ticket::query()->findOrFail($id);
        $this->authorize('create', Booking::class);

        $booking = $this->bookingService->createBooking(
            $request->user(),
            $ticket,
            (int) $request->validated('quantity')
        );

        return $this->successResponse(
            new BookingResource($booking->load('ticket', 'payment')),
            'Booking created successfully.',
            201
        );
    }

    public function index(Request $request): JsonResponse
    {
        $query = Booking::query()->with(['ticket.event', 'payment'])->latest();

        if ($request->user()->role !== UserRole::ADMIN) {
            $query->where('user_id', $request->user()->id);
        }

        $bookings = $query->paginate(15);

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

        $booking = $this->bookingService->cancelBooking($booking);

        return $this->successResponse(new BookingResource($booking), 'Booking cancelled successfully.');
    }
}
