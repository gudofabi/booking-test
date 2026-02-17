<?php

namespace App\Actions\Api\Payment;

use App\Models\Booking;
use App\Models\Payment;
use App\Services\PaymentService;

class ProcessPaymentAction
{
    public static function handle(Booking $booking): Payment
    {
        return app(PaymentService::class)->process($booking->load('ticket', 'user'));
    }
}
