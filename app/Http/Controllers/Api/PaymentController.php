<?php

namespace App\Http\Controllers\Api;

use App\Actions\Api\Payment\CheckBookingPayableAction;
use App\Actions\Api\Payment\ProcessPaymentAction;
use App\Actions\Api\Payment\ShowPaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function store(int $id): JsonResponse
    {
        $booking = Booking::query()->findOrFail($id);
        $this->authorize('pay', $booking);

        $blockedReason = CheckBookingPayableAction::handle($booking);
        if ($blockedReason === CheckBookingPayableAction::BLOCKED_CANCELLED) {
            return $this->errorResponse('Cancelled bookings cannot be paid.', [], 422);
        }

        if ($blockedReason === CheckBookingPayableAction::BLOCKED_CONFIRMED) {
            return $this->errorResponse('Booking is already confirmed.', [], 422);
        }

        $payment = ProcessPaymentAction::handle($booking);

        return $this->successResponse(new PaymentResource($payment), 'Payment processed successfully.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $payment = ShowPaymentAction::handle($id);
        $this->authorize('view', $payment);

        return $this->successResponse(new PaymentResource($payment), 'Payment fetched successfully.');
    }
}
