# best4last

A PHP + MySQL movie archive and review site.

## Features

- Archive page with search + pagination
- Movie detail pages with ratings/reviews
- Auth (register/login/logout) using PHP sessions
- Admin panel for managing movies/users (admin-only)

## Tech Stack

- PHP (Apache + mod_php)
- MySQL / MariaDB
- Tailwind (via CDN)

## Project Structure

- `frontend/`
  - Public pages (`index.html`, `movies.php`, `movie_details.php`, ...)
- `backend/`
  - DB connection + API endpoints (`db.php`, `auth.php`, `reviews.php`, ...)
  - DB bootstrap script: `setup.php`
- `images/`
  - Static assets (posters/backdrops)
- `init.sql`
  - Database schema + seed data

## Local Development (quick)

### 1) Requirements

- Apache + PHP + `php-mysql`
- MySQL server

### 2) Create & seed the database

This repo includes `init.sql` and a helper script.

Run:

```bash
DB_USER=root DB_PASS='YOUR_ROOT_PASSWORD' php backend/setup.php
```

If your MySQL root user has no password:

```bash
DB_USER=root DB_PASS='' php backend/setup.php
```

This will:

- Create the database `movie_review_db` (if needed)
- Import `init.sql`

### 3) Configure DB connection for the app

The app reads DB config from environment variables:

- `DB_HOST` (default `127.0.0.1`)
- `DB_PORT` (default `3306`)
- `DB_NAME` (default `movie_review_db`)
- `DB_USER` (default `best4last_user`)
- `DB_PASS` (**no default; set this**)

Example env (see `backend/.env.example`):

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=movie_review_db
DB_USER=best4last_user
DB_PASS=your_password_here
```

How you set env vars depends on your setup:

- If you run via terminal, you can prefix commands: `DB_PASS=... php ...`
- Under Apache, you can set environment variables via:
  - `/etc/apache2/envvars`, or
  - `SetEnv` in a VirtualHost, or
  - PHP-FPM pool config (if using php-fpm)

## Deploy to Apache (Ubuntu/Debian)

### Option A: Serve under `http://localhost/best4last/frontend/`

1. Copy the repo:

```bash
sudo rsync -a --delete . /var/www/html/best4last/
sudo chown -R www-data:www-data /var/www/html/best4last
sudo systemctl reload apache2
```

2. Open:

- `http://localhost/best4last/frontend/`

### Option B: VirtualHost (clean URL)

Use a VirtualHost with:

- `DocumentRoot` pointing to `.../frontend`
- `Alias /backend` pointing to `.../backend`
- `Alias /images` pointing to `.../images`

This keeps the current frontend/backend split working correctly.

## Admin Access

The seed data creates an admin user:

- Email: `admin@best4last.com`
- Password: `123456`

After logging in as admin, the `ADMIN` link will appear in the navbar.

## Troubleshooting

- If you only see a few movies, your DB likely isn’t seeded. Re-run `backend/setup.php`.
- If you see `Database connection failed`, confirm Apache/PHP is getting `DB_USER`/`DB_PASS`.
- Use `backend/test_connection.php` to sanity-check DB connectivity.

## Security Notes

- Do not commit real secrets. This repo intentionally does not hardcode DB passwords.
- For production, configure HTTPS and consider moving to `php-fpm` + proper secret management.
