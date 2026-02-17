<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('allows organizer to create an event', function () {
    $organizer = User::factory()->organizer()->create();
    Sanctum::actingAs($organizer);

    $response = $this->postJson('/api/events', [
        'title' => 'Organizer Event',
        'description' => 'Desc',
        'date' => now()->addWeek()->toDateTimeString(),
        'location' => 'Austin',
    ]);

    $response->assertCreated()->assertJsonPath('success', true);
    $this->assertDatabaseHas('events', [
        'title' => 'Organizer Event',
        'created_by' => $organizer->id,
    ]);
});

it('blocks customer from creating an event', function () {
    $customer = User::factory()->customer()->create();
    Sanctum::actingAs($customer);

    $response = $this->postJson('/api/events', [
        'title' => 'Nope',
        'date' => now()->addWeek()->toDateTimeString(),
        'location' => 'Dallas',
    ]);

    $response->assertForbidden();
});

it('allows organizer to manage only own tickets', function () {
    $owner = User::factory()->organizer()->create();
    $other = User::factory()->organizer()->create();
    $event = Event::factory()->create(['created_by' => $owner->id]);
    $otherEvent = Event::factory()->create(['created_by' => $other->id]);

    Sanctum::actingAs($owner);

    $this->postJson("/api/events/{$event->id}/tickets", [
        'type' => 'VIP',
        'price' => 150,
        'quantity' => 20,
    ])->assertCreated();

    $this->postJson("/api/events/{$otherEvent->id}/tickets", [
        'type' => 'VIP',
        'price' => 150,
        'quantity' => 20,
    ])->assertForbidden();
});
