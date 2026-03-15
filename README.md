# PrintHub Backend

Laravel backend for the coursework project "Разработка серверной части информационной системы для типографии".

## What is included

- Laravel 12 backend with session-based authentication
- Catalog API for printing products
- User profile API
- Saved calculations API
- Orders API with status history
- Manager/admin endpoints for statistics, users, and all orders
- Seeded demo data for a quick presentation run
- Frontend pages copied to `public/` so the site can be opened through Laravel

## Local run

1. Open the backend folder:

```bash
cd backend
```

2. Create the local SQLite file if needed:

```bash
touch database/database.sqlite
```

3. Run migrations and seed demo data:

```bash
php artisan migrate:fresh --seed
```

4. Start the app:

```bash
composer run dev
```

This project does not require Vite for the current demo build, because the frontend pages are served directly from `public/`.
So `composer run dev` simply starts the Laravel server.

After startup, open the address shown by Laravel and use the pages from `public/`, for example `/index.html`.

If you prefer, you can run the same thing directly:

```bash
php artisan serve
```

## Demo accounts

- Client: `demo@example.com` / `demo1234`
- Client: `guest` / `guest123`
- Manager: `manager` / `manager123`
- Admin: `admin@printhub.ru` / `admin123`

## Database note

The codebase is prepared for MySQL as the target database required by the coursework.
For local verification in this environment, `.env` is configured to SQLite because a local MySQL server is not installed.
To switch to MySQL, update `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=printhub
DB_USERNAME=root
DB_PASSWORD=
```

Then run:

```bash
php artisan migrate:fresh --seed
```

## Verification

Automated feature tests:

```bash
php artisan test
```
