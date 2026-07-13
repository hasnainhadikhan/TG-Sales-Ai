# TG Sales Ai

A full-stack enterprise CRM/ERP: a React SPA frontend and a Laravel REST API backend with MySQL, secured by Sanctum token auth.

## Structure

```
.
├── frontend/     # React + Vite single-page app  (deploy to Vercel)
└── backend/      # Laravel 11 REST API + MySQL    (deploy to a PHP/MySQL host)
```

## Frontend (React + Vite)

```bash
cd frontend
npm install
cp .env.example .env          # set VITE_API_URL to your backend URL
npm run dev                   # http://localhost:5173
npm run build                 # production build → dist/
```

## Backend (Laravel + MySQL)

```bash
cd backend
composer install
cp .env.example .env          # set DB_* credentials
php artisan key:generate
php artisan migrate
php artisan serve             # http://localhost:8000
```

## Deployment

- **Frontend → Vercel:** import the repo, set **Root Directory = `frontend`**, and add an env var
  `VITE_API_URL = https://<your-backend-host>/api`. `vercel.json` handles the SPA routing.
- **Backend → PHP/MySQL host** (Railway, Render, a VPS, or shared hosting with phpMyAdmin).
  Vercel does not run PHP/MySQL, so the backend must be hosted separately and its URL supplied to the frontend.

## Tech stack

React 19 · Vite · Tailwind CSS · Axios · React Router — Laravel 11 · PHP 8 · Sanctum · MySQL
