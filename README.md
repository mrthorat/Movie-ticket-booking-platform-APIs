# Movie Booking API

A REST API for a franchise-based movie ticket booking platform, built with Laravel. It covers theater and show management, real-time seat availability, double-booking prevention, movie data synced from TMDB, and payments through Razorpay.

This repository contains the **backend API only**. The frontend lives in a separate repository.

**[API documentation](https://mrthorat.github.io/Movie-ticket-booking-platform-APIs/api/)**: every endpoint grouped by role, with example requests and real responses. Also available as a [Postman collection](https://mrthorat.github.io/Movie-ticket-booking-platform-APIs/api/collection.json) and an [OpenAPI spec](https://mrthorat.github.io/Movie-ticket-booking-platform-APIs/api/openapi.yaml).

---

## Table of Contents

- [Tech Stack](#tech-stack)
- [How It Works](#how-it-works)
- [API Documentation](#api-documentation)
- [Project Structure](#project-structure)
- [Architectural Decisions](#architectural-decisions)
- [Getting Started](#getting-started)
- [Running Tests](#running-tests)
- [License](#license)

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 13, PHP 8.3+ |
| Database | PostgreSQL |
| Authentication | Laravel Sanctum (token-based) |
| Authorization | Spatie Laravel Permission + Laravel Policies |
| Payments | Razorpay |
| Movie data | TMDB (The Movie Database) |
| Background work | Laravel Queue (database driver) and Scheduler |
| Quality | PHPUnit 11, Mockery, Larastan, Pint |
| API docs | Scribe, published with GitHub Pages |

---

## How It Works

The platform has three roles:

- **Admin**: manages all theaters, screens, seats and shows, and assigns theater owners.
- **Owner**: manages only the theaters they have been assigned.
- **User**: browses movies and shows, books seats and pays.

### Booking flow

1. A user selects seats for a show. The seats are **locked for 15 minutes** and the booking is **reserved**.
2. The user starts a payment, which creates a Razorpay order. The booking moves to **payment pending**.
3. Razorpay notifies the API through a **webhook**. A successful payment confirms the booking and marks the seats as booked. A failed payment releases the seats.
4. If the user cancels, or the 15-minute hold runs out, the seats are released automatically.

### Status lifecycles

```
Show seat:  available → locked → booked
Booking:    reserved → payment_pending → confirmed
                     ↘ cancelled / expired / failed (seats released)
Payment:    initiated → captured / failed
```

---

## API Documentation

The full reference is published at **[mrthorat.github.io/Movie-ticket-booking-platform-APIs/api](https://mrthorat.github.io/Movie-ticket-booking-platform-APIs/api/)**. Endpoints are grouped by who can call them (Public, All roles, User, Owner, Admin), then by module.

- **Postman:** import the [collection](https://mrthorat.github.io/Movie-ticket-booking-platform-APIs/api/collection.json).
- **OpenAPI 3:** use the [spec](https://mrthorat.github.io/Movie-ticket-booking-platform-APIs/api/openapi.yaml) with Swagger UI, Insomnia or a client generator.

**Authentication:** `POST /api/login` returns a token. Send it as `Authorization: Bearer <token>`. Tokens expire after 24 hours. Login and register are limited to 10 requests per minute per IP.

### Regenerating the docs

[Scribe](https://scribe.knuckles.wtf) builds the docs from controller attributes into `docs/api/`, which is committed and served by GitHub Pages. To record real responses, Scribe calls the user-facing GET endpoints, so it needs a token for a seeded `user` account. Against a seeded local database, create a temporary token, generate, then revoke it (Git Bash or another POSIX shell):

```bash
TOKEN=$(php artisan tinker --execute='echo App\Models\User::where("email","user@portal.me")->firstOrFail()->createToken("scribe-docs")->plainTextToken;')
SCRIBE_AUTH_KEY="$TOKEN" php artisan scribe:generate
php artisan tinker --execute='Laravel\Sanctum\PersonalAccessToken::where("name","scribe-docs")->delete();'
```

---

## Project Structure

```
app/
├── DTOs/            # MovieDTO: the single mapping point between TMDB data and our models
├── Exceptions/      # Typed domain and external-API exceptions
├── Http/
│   ├── Controllers/ # Thin controllers, split into Admin/, Owner/ and user-facing
│   ├── Requests/    # Input validation
│   └── Resources/   # Response shaping
├── Jobs/            # TMDB sync, show-seat population, expired-hold release
├── Models/          # Eloquent models with status constants
├── Observers/       # Model lifecycle hooks (e.g. a new show triggers seat population)
├── Policies/        # Ownership-based authorization
├── Repositories/    # Movie data access
├── Services/        # Business logic: booking, payment, movies, theater owners
└── Traits/          # Shared API response format

routes/
├── api.php          # Public, authentication and user routes
├── admin.php        # /api/v1/admin/*
├── owner.php        # /api/v1/owner/*
└── console.php      # Scheduled jobs

docs/api/            # Generated API docs, served by GitHub Pages
storage/responses/   # Captured example responses used in the docs
```

Exception-to-JSON handling is centralized in `bootstrap/app.php`.

---

## Architectural Decisions

### 1. Preventing double bookings

**The Problem:** Two users can try to book the same seat at the same moment. Checking availability and then saving is not enough, because both requests can pass the check before either one saves.

**The Solution:** Booking runs inside a database transaction that takes a row lock (`SELECT ... FOR UPDATE`) on the requested seats. A second request waits for the lock, sees that the seat is no longer available, and gets a `409 Conflict`. As a final safeguard, a partial unique index on `booking_seats` allows only one pending or confirmed booking per show seat, so the database itself rejects a double booking even if the application logic has a gap.

---

### 2. One path for releasing seats

**The Problem:** Seats can be released for several reasons: the user cancels, the hold expires, or the payment fails. Separate code for each case risks inconsistent behavior, such as freeing a seat that has just been confirmed.

**The Solution:** All three cases go through a single method, `BookingService::releaseHolds()`. It locks only bookings that are still active, releases their seats, and records the final status (`cancelled`, `expired` or `failed`). If the booking was confirmed in the meantime, nothing changes. It always locks rows in the same order to avoid deadlocks.

---

### 3. Expiring seat holds in the background

**The Problem:** Abandoned bookings would keep seats locked forever, and the cleanup must not slow down as the tables grow.

**The Solution:** A scheduled job (`UnlockShowSeatsJob`) runs every minute and releases expired holds in bounded batches. It uses `SKIP LOCKED`, so it never waits on a booking that a webhook is processing at that moment; the next run picks it up. A job-level lock ensures only one copy runs at a time, even with multiple queue workers. If a batch fails, the job retries its bookings one by one so a single bad record cannot block the rest.

---

### 4. Creating show seats asynchronously

**The Problem:** Every new show needs one seat-availability row per seat in the screen. Doing this during the HTTP request would make show creation slow.

**The Solution:** A model observer dispatches `PopulateShowSeatsJob` when a show is created, so the API responds immediately. The job inserts all rows in bulk and is safe to retry: it is unique per show, and `insertOrIgnore` skips rows that already exist.

---

### 5. The webhook is the source of truth for payments

**The Problem:** The frontend reports payment success after checkout, but that signal can be forged or lost. Razorpay webhooks can also arrive more than once, or fail to process temporarily.

**The Solution:** Only the signed Razorpay webhook confirms a booking. The signature is verified against the raw request body with a constant-time comparison. Processing is idempotent: a payment that is already captured is not processed again. If processing fails, the API returns `503` so that Razorpay retries the delivery later.

---

### 6. Payment gateway behind an interface

**The Problem:** Coupling business logic directly to Razorpay would make it hard to test and hard to add another provider.

**The Solution:** Services depend on `PaymentGatewayInterface`, and Razorpay is one implementation bound in `AppServiceProvider`. Tests can use a fake gateway, and adding a provider means writing one new class.

---

### 7. Role- and ownership-based authorization

**The Problem:** Roles alone are not enough. An owner should manage *their own* theaters, not every theater on the platform.

**The Solution:** Spatie roles and permissions control access at the route level (admin, owner, user). Laravel Policies then check ownership for each resource. All owner policies extend a shared `OwnerPolicy`, which follows model relationships (seat → screen → theater) to reach the theater. Because policies do not depend on the HTTP request, the same rules work in controllers, jobs and tests.

---

### 8. Resilient movie data from TMDB

**The Problem:** Movie listings depend on an external API that can be slow, rate-limited or down.

**The Solution:** A scheduled job syncs movies from TMDB into the local database, and the API serves listings from the database first. When a movie is stale, the API refetches it from TMDB. If TMDB is unavailable, the API serves the stale copy instead. Typed exceptions separate errors that are worth retrying (connection issues, rate limits) from errors that are not (an invalid API key). `MovieDTO` is the only place that knows TMDB's field names.

---

### 9. Consistent API responses

**The Problem:** Clients need a predictable response shape for both success and error cases.

**The Solution:** Controllers use a shared `ApiResponse` trait for success responses, and exceptions are converted to the same JSON format (`status`, `message`, `errors`) in one place in `bootstrap/app.php`. Validation errors (422) and rate-limit errors (429) keep Laravel's standard shape.

---

### 10. Testing against a real database

**The Problem:** The booking guarantees rely on PostgreSQL features (row locks, `SKIP LOCKED` and partial indexes) that an in-memory SQLite database does not support.

**The Solution:** The test suite runs against a real PostgreSQL database, so tests exercise the same locking and constraint behavior as production.

---

## Getting Started

**Requirements:** PHP 8.3+, Composer, PostgreSQL.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set:

- `DB_*`: your PostgreSQL credentials (the defaults assume a local server on port `5432`)
- `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`: from the Razorpay dashboard
- `MOVIES_DB_API_KEY`: your TMDB API key

Then set up the database and start the services, each in its own terminal:

```bash
php artisan migrate --seed

php artisan serve          # the API
php artisan queue:work     # background jobs
php artisan schedule:work  # scheduled jobs (TMDB sync, expired-hold release)
```

In production, replace `schedule:work` with a single cron entry:

```
* * * * * php artisan schedule:run
```

### Seeded accounts

`php artisan migrate --seed` creates sample theaters, a demo show with 20 seats ready to book, and one account per role, all with the password `Password@1`:

| Role | Email |
|---|---|
| Admin | admin2@portal.me |
| Owner | theater.owner@portal.me |
| User | user@portal.me |

These accounts are for local development only.

---

## Running Tests

Tests need a PostgreSQL database named `test`. Copy `.env.testing.example` to `.env.testing`, adjust the connection details, and then run:

```bash
php artisan test
```

The suite covers booking and seat locking, cancellation, hold expiry, webhook handling (valid, duplicate, failed, retried and malformed webhooks), authentication (including token expiry and login rate limiting), and the TMDB sync job.

---

## License

This project is released under the [MIT License](LICENSE).
