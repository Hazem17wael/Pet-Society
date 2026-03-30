# Pet Society (Laravel API)

Pet Society is a Laravel-based REST API that supports a “pet social” workflow:

- User registration/login with email verification (OTP)
- Pet profiles (store PDFs + images)
- Adoption listings and “interested” tracking
- Tinder-like matching between pets (likes + match notifications)
- Products + checkout that creates orders and order line items
- Direct messaging (simple user-to-user chat)
- Locations and location comments

## Tech Stack

- Backend: Laravel 10 (PHP 8.1+)
- Auth: Laravel Passport (`auth:api`, `verified` middleware group on routes)
- Frontend tooling: Vite (configured in `vite.config.js`)
- Storage: Laravel filesystem (uploads are stored locally by default)

## Requirements

- PHP >= 8.1
- Composer
- MySQL (development) with a database that matches your `.env`
- Node.js (optional, only if you run the frontend build/watch)

## Setup

1. Install PHP dependencies:
   - `composer install`
2. Install JS dependencies (if you use the Vite assets):
   - `npm install`
3. Create your environment file:
   - Copy `.env.example` to `.env`
4. Configure your `.env`:
   - `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `APP_KEY` (or run `php artisan key:generate`)
   - Ensure Passport keys exist (defaults are in your `.env`):
     - `PASSPORT_PRIVATE_KEY`
     - `PASSPORT_PUBLIC_KEY`
5. Run migrations:
   - `php artisan migrate`
6. (One-time) Install Passport keys (if needed by your setup):
   - `php artisan passport:install`

## Running the App

- Start API server:
  - `php artisan serve`
- Start Vite (only if you have a frontend consuming the API):
  - `npm run dev`

## API Routes

API routes are defined in:

- `routes/api.php`

Authentication:
- Guest routes: `register`, `login`, `verify`, `resend`, `send`, `setPassword`
- Protected routes: `auth:api` + `verified` middleware group (see `routes/api.php`)

## Testing

Run the PHPUnit suite:

- `php artisan test`

This project includes feature tests under `tests/Feature/` (auth, pets, orders, adoption ownership checks, and tinder like/match behavior).

## Notes

- This repository currently stores pet “file” uploads as PDFs into the `pdfs` directory and images into the `images` directory (see `app/Http/Controllers/PetController.php`).
- Notifications for matches use Firebase Cloud Messaging (see `app/Notifications/MatchNotification.php`).

