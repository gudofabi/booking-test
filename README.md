# Event Booking System API

Laravel 12 backend API for event booking with:
- Fortify + Sanctum authentication
- Role-based authorization (`admin`, `organizer`, `customer`)
- Event, ticket, booking, payment flows
- Booking oversell/double-booking middleware
- Queued booking confirmation notification
- Cached event listing with invalidation

## Tech Stack
- PHP 8.2+
- Laravel 12
- SQLite (local default in this repo) or MySQL
- Laravel Fortify
- Laravel Sanctum
- Pest for tests

## Setup
1. Install dependencies:
```bash
composer install
```

2. Prepare environment:
```bash
cp .env.example .env
php artisan key:generate
```

3. Use SQLite (current local setup):
```bash
touch database/database.sqlite
```
Set in `.env`:
```env
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/project/database/database.sqlite
QUEUE_CONNECTION=database
```

4. Run migrations and seeders:
```bash
php artisan migrate:fresh --seed
```

5. Start app and queue worker:
```bash
php artisan serve
php artisan queue:work
```

## Roles and Permissions
- `admin`: manage all events, tickets, bookings, payments
- `organizer`: manage only own events/tickets
- `customer`: create bookings, view/cancel own bookings, pay own bookings
- Booking cancel is owner-only (`customer` who owns it). Admin can view/pay but not cancel other users' bookings.

## Auth Flow (Fortify + Sanctum)
- Register/Login return a Sanctum bearer token.
- Use token as:
```http
Authorization: Bearer <token>
Accept: application/json
```
- `Accept: application/json` is still recommended, but `/api/*` routes are configured to always return JSON errors.

## Project Structure (Action Pattern)
- Controllers are thin and delegate use-cases to single-responsibility Action classes.
- Actions are grouped by domain in `app/Actions/Api/*`, one class per use case, with static entrypoint `handle(...)`.
- Example:
  - `app/Actions/Api/Event/ListEventsAction.php`
  - `app/Actions/Api/Event/StoreEventAction.php`
  - `app/Actions/Api/Event/DeleteEventAction.php`

## API Endpoints
### Auth
- `POST /api/register`
- `POST /api/login`
- `POST /api/logout` (auth)
- `GET /api/me` (auth)

### Events
- `GET /api/events`
- `GET /api/events/{id}`
- `POST /api/events` (organizer/admin)
- `PUT /api/events/{id}` (organizer/admin, own event for organizer)
- `DELETE /api/events/{id}` (organizer/admin, own event for organizer)

### Tickets
- `POST /api/events/{event_id}/tickets` (organizer/admin)
- `PUT /api/tickets/{id}` (organizer/admin)
- `DELETE /api/tickets/{id}` (organizer/admin)

### Bookings
- `POST /api/tickets/{id}/bookings` (customer)
- `GET /api/bookings` (customer own; admin all)
- `PUT /api/bookings/{id}/cancel` (customer own)

### Payments
- `POST /api/bookings/{id}/payment` (customer own / admin)
- `GET /api/payments/{id}` (owner/admin)

Payment retries:
- Each retry creates a new `payments` record for the same booking.
- Booking remains `pending` on failed payment.
- Booking becomes `confirmed` on successful payment.
- Further payment attempts are blocked once booking is `confirmed`.

Deletion constraints:
- Ticket delete is blocked when bookings already exist for that ticket.
- Event delete is blocked when any ticket under that event already has bookings.
- API returns user-friendly `422` messages for these cases.

## JSON Response Envelope
Success:
```json
{
  "success": true,
  "message": "Human readable message",
  "data": {}
}
```

Error:
```json
{
  "success": false,
  "message": "Human readable error",
  "errors": {}
}
```

Authorization errors (`403`) return:
```json
{
  "success": false,
  "message": "You are not allowed to perform this action.",
  "errors": []
}
```

For booking-related policy denials, response message is more specific, for example:
- `Only customers can create bookings.`
- `You can only cancel your own booking.`

## Seeders
Database seeding is modular and called by `DatabaseSeeder`:
- `UserSeeder`
- `EventSeeder`
- `TicketSeeder`
- `BookingPaymentSeeder`

Seed data includes:
- 2 admins, 3 organizers, 10 customers
- 5 events, 15 tickets
- 20 bookings with strict ticket quantity limits
- mixed paid/unpaid bookings (`success`/`failed`, no `refunded` by default)

## Postman
Import collection:
- `postman/Event Booking System.postman_collection.json`

Collection variables:
- `base_url` (default `http://127.0.0.1:8000`)
- `token`
- `event_id`
- `ticket_id`
- `booking_id`
- `payment_id`

Recommended test order in Postman:
1. `Auth > Register` or `Auth > Login`
2. `Events > List Events`
3. `Bookings > Create Booking`
4. `Payments > Create Payment`
5. `Auth > Me`
6. `Auth > Logout`

## Run Tests
```bash
php artisan test
```

## Notes
- Queue worker must be running to process queued notifications.
- Event list is cached and invalidated on event/ticket create/update/delete.
