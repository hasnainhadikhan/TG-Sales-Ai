# TG Sales Ai — Laravel Backend

REST API (Laravel 13 + Sanctum) for the TG Sales Ai React frontend.
Database: MySQL/MariaDB via **phpMyAdmin** (`tg_sales_ai`).

Full spec: see `../TG-Sales-Ai/backend.md`.

## Run it

1. **Start MySQL** (XAMPP control panel → MySQL, or `sudo /opt/lampp/lampp startmysql`).
   phpMyAdmin: http://localhost/phpmyadmin (DB: `tg_sales_ai`).

2. **Start the API:**
   ```bash
   cd backend
   php artisan serve            # http://localhost:8000
   ```

3. **Start the frontend** (separate terminal):
   ```bash
   cd ../TG-Sales-Ai
   npm run dev                  # http://localhost:5173
   ```
   `TG-Sales-Ai/.env` already points `VITE_API_URL` at the API.

## Reset / reseed the database
```bash
php artisan migrate:fresh --seed
```

## Demo login
- **Admin:** `admin@tg.local` / `password`  → `POST /api/auth/login` returns a bearer token.
- **Client portal:** any seeded client email / `portal123`.

## Notes
- Every response is wrapped as `{ "data": ... }` (what the frontend's `useApi` expects).
- Auth is currently **open** for local bring-up. To lock it down, uncomment the
  `Route::middleware('auth:sanctum')->group(...)` wrapper in `routes/api.php`.
- AI endpoints (`/api/ai/*`) return a "not configured" message until you set
  `ANTHROPIC_API_KEY` in `.env`.
- 151 API routes: `php artisan route:list`.
