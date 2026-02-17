# CODEx_PROMPT.md — Event Booking System (Laravel) Skill Test Set 2 (Fortify + Sanctum)

You are implementing a Laravel backend API for an Event Booking System.
Follow Laravel best practices: thin controllers, FormRequests, Policies, Resources, Services, DB transactions, queued notifications, caching, and tests.

## Non-Negotiables
- Use **Laravel Fortify** for auth workflows (register/login/etc.) and make it **API-first** (JSON only, no redirects, no views).
- Use **Laravel Sanctum** for issuing **Bearer** tokens and protecting routes via `auth:sanctum`.
- Use migrations, factories, seeders.
- Consistent JSON response envelope across all endpoints, including errors.
- Custom Middleware: prevent overselling / double booking.
- Service: PaymentService (mock success/failure).
- Trait: CommonQueryScopes with `filterByDate()` + `searchByTitle()`.
- Queued Notification: notify customer when booking confirmed.
- Cache events list; invalidate on event/ticket mutations.
- Tests: feature + unit; cover edge cases.

References (for implementation correctness):
- Fortify docs: https://laravel.com/docs/12.x/fortify
- Sanctum docs: https://laravel.com/docs/12.x/sanctum
- Queues: https://laravel.com/docs/12.x/queues
- Notifications: https://laravel.com/docs/12.x/notifications

---

## 0) Project Setup Checklist
1) Install Fortify + Sanctum.
2) Configure queues:
   - `.env`: `QUEUE_CONNECTION=database`
   - run: `php artisan queue:table && php artisan migrate`
   - local worker: `php artisan queue:work`
3) Ensure API routes live in `routes/api.php`.
4) Ensure requests send `Accept: application/json` to avoid redirects / HTML responses.
5) Prefer PHP backed enums + DB enum columns for role/status fields.

---

## 1) Database & Models (Migrations + Relationships)

Create models: User, Event, Ticket, Booking, Payment.

### Enums (PHP)
Create:
- `app/Enums/UserRole.php` => admin|organizer|customer
- `app/Enums/BookingStatus.php` => pending|confirmed|cancelled
- `app/Enums/PaymentStatus.php` => success|failed|refunded

### Migrations

#### users table
Modify default users migration (fresh project):
- id
- name
- email unique
- password
- phone nullable
- role enum('admin','organizer','customer') default 'customer'
- timestamps

Add casts in User:
- password => 'hashed'
- role => UserRole::class

#### events table
- id
- title string
- description text nullable
- date datetime
- location string
- created_by foreignId users.id (index)
- timestamps
Indexes: date, location, created_by

#### tickets table
- id
- type string (VIP, Standard, etc.)
- price decimal(10,2)
- quantity unsignedInteger
- event_id foreignId events.id
- timestamps
Indexes: event_id, type

#### bookings table
- id
- user_id foreignId users.id
- ticket_id foreignId tickets.id
- quantity unsignedInteger
- status enum('pending','confirmed','cancelled') default 'pending'
- timestamps
Indexes: user_id, ticket_id, status

#### payments table
- id
- booking_id foreignId bookings.id unique
- amount decimal(10,2)
- status enum('success','failed','refunded')
- timestamps
Indexes: booking_id, status

### Delete behavior (choose sensible defaults)
- Deleting Event cascades Tickets.
- Deleting Ticket is **restricted if bookings exist** (preserve booking history).
- Deleting Booking (if ever) cascades Payment.

Implement this via FK constraints or application-level checks.
Bookings should be cancelled via status, not hard-deleted.

### Relationships to implement
- User hasMany Events (created_by)
- User hasMany Bookings
- User hasManyThrough Payments via Bookings (no user_id column in payments)
- Event belongsTo User (created_by)
- Event hasMany Tickets
- Ticket belongsTo Event
- Ticket hasMany Bookings
- Booking belongsTo User
- Booking belongsTo Ticket
- Booking hasOne Payment
- Payment belongsTo Booking

### Factories & Seeders
Factories for all models.
Seeder creates:
- 2 admins
- 3 organizers
- 10 customers
- 5 events (owned by organizers)
- 15 tickets (distributed across events)
- 20 bookings (respect ticket quantity limits)
Optional: a mix of paid/unpaid bookings.

---

## 2) Trait: CommonQueryScopes
Create `app/Traits/CommonQueryScopes.php`:
- `scopeFilterByDate($query, ?string $from = null, ?string $to = null)`
  - if $from: whereDate('date','>=',$from)
  - if $to: whereDate('date','<=',$to)
- `scopeSearchByTitle($query, ?string $search = null)`
  - if $search: where('title','like',"%{$search}%")

Attach trait to Event model.

---

## 3) Authentication (Fortify + Sanctum) — API First

We must expose these endpoints (skill test):
- POST `/api/register`
- POST `/api/login`
- POST `/api/logout` (auth required)
- GET  `/api/me` (auth required)

### Fortify Setup (API mode)
- Publish config.
- In `config/fortify.php`:
  - `'views' => false`
  - `'prefix' => 'api'`  (so Fortify routes become /api/login etc.)
  - `'middleware' => ['api']` (and optionally throttle)
- Ensure Fortify registers routes (check `php artisan route:list`).

### JSON Responses + Token Issuing
Fortify defaults may redirect; we must return JSON always.
Create custom response classes:
- `app/Http/Responses/LoginResponse.php` implements `Laravel\Fortify\Contracts\LoginResponse`
- `app/Http/Responses/RegisterResponse.php` implements `Laravel\Fortify\Contracts\RegisterResponse`

In both responses:
- Get authenticated user (`$request->user()`).
- Create Sanctum token:
  - `$token = $user->createToken('api-token')->plainTextToken;`
- Return consistent JSON envelope:
  - success: true
  - message
  - data: token + user

Bind them in a provider (FortifyServiceProvider register):
- bind LoginResponse contract to custom class
- bind RegisterResponse contract to custom class

### Registration Validation
Use Fortify CreateNewUser action, but ensure it validates:
- name, email unique, password confirmed/min length
- phone nullable
- role optional; default customer (do NOT allow self-register as admin unless required; safest is force customer)

### Logout + Me
Even if Fortify provides logout, we must ensure we meet required endpoint behavior.
Implement:
- POST `/api/logout`:
  - protected by `auth:sanctum`
  - revoke current token: `$request->user()->currentAccessToken()->delete();`
- GET `/api/me`:
  - protected by `auth:sanctum`
  - return user in JSON envelope

Routing Note:
Preferred approach:
- Use Fortify for /api/login and /api/register
- Use custom controller for /api/logout and /api/me

---

## 4) Authorization (RBAC) — Policies

Roles:
- admin: manage all
- organizer: manage own events/tickets
- customer: book tickets + view/cancel own bookings + pay own booking

Create policies:
- EventPolicy: viewAny/view/create/update/delete
  - admin: allow all
  - organizer: allow create, update/delete if created_by == user.id
  - customer: read-only
- TicketPolicy: create/update/delete based on ticket.event.created_by or admin
- BookingPolicy: create (customer only), view (own/admin), cancel (own), pay (own/admin)
- PaymentPolicy: view (own/admin)

Register policies in AuthServiceProvider.
Controllers must call `$this->authorize(...)` or `authorizeResource()`.

---

## 5) API Response Standard (Consistent Envelope)

All endpoints must return:

### Success
```json
{
  "success": true,
  "message": "Human readable",
  "data": {}
}
