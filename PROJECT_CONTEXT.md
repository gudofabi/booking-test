# Project Context: Event Booking System (Laravel) — Skill Test Set 2

## Goal
Build a production-style **Event Booking System backend** using **Laravel + Sanctum**.
Must include:
- Authentication (Sanctum)
- Event & Ticket management
- Booking & mocked payments
- Role-based Access Control (admin, organizer, customer)
- Custom Middleware (prevent double booking / overselling)
- Reusable components (Services + Traits)
- Notifications (queued)
- Caching (events list)
- Tests (feature + unit) with high coverage
- Seeded data + Postman + README

This codebase should follow Laravel best practices:
- Thin controllers
- Validation via FormRequest classes
- Business logic in Services
- Policies or middleware for authorization
- API Resources for response shaping
- Database transactions for booking/payment flows

---

## Roles & Permissions

### Roles (User.role enum)
- `admin`
- `organizer`
- `customer`

### Authorization rules
- **Admin**: manage all events, tickets, bookings, payments
- **Organizer**: manage only **their own** events + tickets
- **Customer**: book tickets, view/cancel own bookings, pay for own bookings

Enforce with:
- Policies (preferred) OR
- role middleware + ownership checks

---

## Entities & Relationships (Required)

### User
Columns:
- id
- name
- email (unique)
- password (hashed)
- phone (nullable)
- role (enum: admin, organizer, customer)

Relationships:
- user hasMany events
- user hasMany bookings
- user hasMany payments

### Event
Columns:
- id
- title
- description (nullable/text)
- date (datetime)
- location (string)
- created_by (FK users.id)

Relationships:
- event belongsTo user (creator)
- event hasMany tickets

### Ticket
Columns:
- id
- type (VIP, Standard, etc.)
- price (decimal)
- quantity (int)
- event_id (FK)

Relationships:
- ticket belongsTo event
- ticket hasMany bookings

### Booking
Columns:
- id
- user_id (FK)
- ticket_id (FK)
- quantity (int)
- status (enum: pending, confirmed, cancelled)

Relationships:
- booking belongsTo user
- booking belongsTo ticket
- booking hasOne payment

### Payment
Columns:
- id
- booking_id (FK)
- amount (decimal)
- status (enum: success, failed, refunded)

Relationships:
- payment belongsTo booking

---

## API Endpoints (Required)

### Auth
- POST `/api/register`
- POST `/api/login`
- POST `/api/logout` (auth required)
- GET  `/api/me` (auth required)

### Events
- GET `/api/events` (pagination, search by title, filter by date/location)
- GET `/api/events/{id}` (include tickets)
- POST `/api/events` (organizer/admin)
- PUT `/api/events/{id}` (organizer/admin; organizer only own)
- DELETE `/api/events/{id}` (organizer/admin; organizer only own)

### Tickets
- POST `/api/events/{event_id}/tickets` (organizer/admin; organizer only own event)
- PUT `/api/tickets/{id}` (organizer/admin; organizer only own event)
- DELETE `/api/tickets/{id}` (organizer/admin; organizer only own event)

### Bookings
- POST `/api/tickets/{id}/bookings` (customer)
- GET  `/api/bookings` (customer: own bookings; admin: all if implemented)
- PUT  `/api/bookings/{id}/cancel` (customer: own booking)

### Payments
- POST `/api/bookings/{id}/payment` (mock payment; customer: own booking)
- GET  `/api/payments/{id}` (owner/admin)

---

## Response Format (Consistent REST)
All endpoints must return consistent JSON.

Success format:
```json
{
  "success": true,
  "message": "Human readable message",
  "data": {}
}

