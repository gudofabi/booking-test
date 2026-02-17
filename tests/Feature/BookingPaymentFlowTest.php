<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('prevents double booking for same ticket by same customer', function () {
    $organizer = User::factory()->organizer()->create();
    $customer = User::factory()->customer()->create();
    $event = Event::factory()->create(['created_by' => $organizer->id]);
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'quantity' => 10,
    ]);

    Sanctum::actingAs($customer);

    $this->postJson("/api/tickets/{$ticket->id}/bookings", ['quantity' => 2])
        ->assertCreated();

    $this->postJson("/api/tickets/{$ticket->id}/bookings", ['quantity' => 1])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

it('prevents overselling when remaining quantity is insufficient', function () {
    $organizer = User::factory()->organizer()->create();
    $firstCustomer = User::factory()->customer()->create();
    $secondCustomer = User::factory()->customer()->create();
    $event = Event::factory()->create(['created_by' => $organizer->id]);
    $ticket = Ticket::factory()->create([
        'event_id' => $event->id,
        'quantity' => 5,
    ]);

    Sanctum::actingAs($firstCustomer);
    $this->postJson("/api/tickets/{$ticket->id}/bookings", ['quantity' => 4])
        ->assertCreated();

    Sanctum::actingAs($secondCustomer);
    $this->postJson("/api/tickets/{$ticket->id}/bookings", ['quantity' => 2])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

it('creates a payment once and blocks duplicate payments', function () {
    $customer = User::factory()->customer()->create();
    $booking = Booking::factory()->create([
        'user_id' => $customer->id,
        'status' => BookingStatus::PENDING,
    ]);

    Sanctum::actingAs($customer);

    $first = $this->postJson("/api/bookings/{$booking->id}/payment");
    $first->assertCreated()->assertJsonPath('success', true);

    $this->postJson("/api/bookings/{$booking->id}/payment")
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(PaymentStatus::tryFrom($first->json('data.status')))->not->toBeNull();
});

