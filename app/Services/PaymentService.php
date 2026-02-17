<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\BookingConfirmedNotification;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function process(Booking $booking): Payment
    {
        return DB::transaction(function () use ($booking): Payment {
            $amount = $booking->ticket->price * $booking->quantity;
            $paymentStatus = $this->determineStatus();

            $payment = Payment::query()->create([
                'booking_id' => $booking->id,
                'amount' => $amount,
                'status' => $paymentStatus,
            ]);

            if ($paymentStatus === PaymentStatus::SUCCESS) {
                $booking->update(['status' => BookingStatus::CONFIRMED]);
                $booking->user->notify(new BookingConfirmedNotification($booking->refresh()));
            }

            return $payment;
        });
    }

    protected function determineStatus(): PaymentStatus
    {
        return fake()->boolean(80) ? PaymentStatus::SUCCESS : PaymentStatus::FAILED;
    }
}
