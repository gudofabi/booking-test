<?php

namespace App\Http\Controllers\Api;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    public function store(int $id): JsonResponse
    {
        $booking = Booking::query()->findOrFail($id);
        $this->authorize('pay', $booking);

        if ($booking->status === BookingStatus::CANCELLED) {
            return $this->errorResponse('Cancelled bookings cannot be paid.', [], 422);
        }

        if ($booking->payment()->exists()) {
            return $this->errorResponse('Payment already exists for this booking.', [], 422);
        }

        $payment = $this->paymentService->process($booking->load('ticket', 'user'));

        return $this->successResponse(new PaymentResource($payment), 'Payment processed successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $payment = Payment::query()->findOrFail($id);
        $this->authorize('view', $payment);

        return $this->successResponse(new PaymentResource($payment), 'Payment fetched successfully.');
    }
}
