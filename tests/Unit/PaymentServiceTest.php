<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Notifications\BookingConfirmedNotification;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('marks booking confirmed and sends notification on successful payment', function () {
    Notification::fake();

    $booking = Booking::factory()->create([
        'status' => BookingStatus::PENDING,
    ]);

    $service = new class extends PaymentService
    {
        protected function determineStatus(): PaymentStatus
        {
            return PaymentStatus::SUCCESS;
        }
    };

    $payment = $service->process($booking->load('ticket', 'user'));

    expect($payment->status)->toBe(PaymentStatus::SUCCESS);
    expect($booking->refresh()->status)->toBe(BookingStatus::CONFIRMED);

    Notification::assertSentTo($booking->user, BookingConfirmedNotification::class);
});

it('keeps booking pending on failed payment', function () {
    $booking = Booking::factory()->create([
        'status' => BookingStatus::PENDING,
    ]);

    $service = new class extends PaymentService
    {
        protected function determineStatus(): PaymentStatus
        {
            return PaymentStatus::FAILED;
        }
    };

    $payment = $service->process($booking->load('ticket', 'user'));

    expect($payment->status)->toBe(PaymentStatus::FAILED);
    expect($booking->refresh()->status)->toBe(BookingStatus::PENDING);
});

