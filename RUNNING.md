# How to Run Jamoon Laundry on This PC

> Target machine: Windows laptop at `D:\Laundry-Management-System`
> Verified environment: **Docker Desktop 29.x** (PHP/MySQL/XAMPP are **not** installed)
>
> For architecture details see [ARCHITECTURE.md](ARCHITECTURE.md). For project background see [README.md](README.md).

---

## 0. Updating an existing install (v2)

Run the update script from PowerShell (it backs up your folder first, keeps your images, rebuilds Docker and migrates the database):

```powershell
cd D:\
powershell -ExecutionPolicy Bypass -File .\update-jamoon.ps1
```

If you only pulled new code, you can migrate by hand:

```powershell
cd D:\Laundry-Management-System
docker compose up -d --build
docker compose exec web php bin/migrate.php
```

`bin/migrate.php` is safe to run many times. See `CHANGES.md` for what changed.

**Still slow on Windows?** Docker reads files on `D:\` through a slow bridge. For the fastest
setup, keep the project inside WSL (e.g. `\\wsl$\Ubuntu\home\<you>\Laundry-Management-System`)
and run `docker compose up -d` from there.

---

## 1. TL;DR

```powershell
cd D:\Laundry-Management-System
docker compose up -d --build
```

Then open **http://localhost:8000**

| Login | Username | Password |
|---|---|---|
| Admin | `admin@jamoon` | `jamoon&@jamoon` |
| Test user | `user@test` | `password` |
| New user | use the **Sign up** form | (your choice, min 6 chars) |

> The seeded users `jame`, `jame1`, `jame2` have hashed passwords that are not documented. Use `user@test` / `password` for regular-user testing, or register a new account.

---

## 2. What is in the Docker setup

| File | Purpose |
|---|---|
| `docker-compose.yml` | Defines the `web` and `db` services, ports, volume, and SQL auto-import. |
| `Dockerfile` | Builds `php:8.2-apache` with the `pdo_mysql` extension. |
| `php-uploads.ini` | Raises upload limits to 10 MB and enables dev error display. |
| `.dockerignore` | Keeps large media and `.git` out of the build context. |
| `app/` | MVC application code: controllers, services, repositories, views, core, and config. |
| `public/` | Web root: front controller (`index.php`), `.htaccess`, and all CSS/JS/image assets. |

Apache's `DocumentRoot` is set to `/var/www/html/public` so only the front controller and public assets are served.

Port mapping:

| Service | Host port | Container port |
|---|---|---|
| Web (Apache/PHP) | `8000` | `80` |
| MariaDB | `3307` | `3306` |

Your existing Postgres and RabbitMQ containers are **not affected**.

---

## 3. Prerequisites

- **Docker Desktop** installed and running (`docker ps` must work).
- Ports **8000** and **3307** free on the host.
- No PHP/MySQL installation is required.

Check Docker:

```powershell
docker --version
docker ps
```

---

## 4. First run (build + start + import DB)

Run from the project folder:

```powershell
cd D:\Laundry-Management-System
docker compose up -d --build
```

What happens on the first run:

1. MariaDB image is pulled and the `db` container starts.
2. Because the `db_data` volume is empty, `jamoon_laundry.sql` is imported automatically.
3. The `web` image is built (installs `pdo_mysql`) and the app starts.
4. The app connects to `db:3306` using the environment values.

This can take a few minutes the first time.

---

## 5. Verify it is running

```powershell
docker compose ps
```

You should see both containers `Up` and `db` as `healthy`.

Check the database tables and seed counts:

```powershell
docker compose exec -T db mariadb -ujamoon -pjamoon jamoon_laundry -e "SHOW TABLES; SELECT COUNT(*) AS users FROM users; SELECT COUNT(*) AS machines FROM washing_machines;"
```

Expected: `bookings`, `machine_types`, `users`, `washing_machines`; 4 users; 6 machines.

Open the app:

- Home: http://localhost:8000/
- Login: http://localhost:8000/login.php
- Admin panel: http://localhost:8000/admin.php (after admin login)

---

## 6. Daily commands

```powershell
# Start existing containers (no rebuild)
docker compose up -d

# Stop containers (data is kept)
docker compose down

# Stop and delete the database volume (next start re-imports the SQL)
docker compose down -v

# View logs
docker compose logs -f web
docker compose logs -f db

# Restart one service
docker compose restart web

# Rebuild the web image (only needed after Dockerfile/php.ini changes)
docker compose up -d --build

# Open a shell in the web container
docker compose exec web bash

# Open a MariaDB prompt
docker compose exec db mariadb -ujamoon -pjamoon jamoon_laundry
```

PHP, CSS, JS, and HTML changes are **live** because the project folder is mounted into the container — no rebuild needed.

---

## 7. Database access

| Setting | Value |
|---|---|
| Host (from your PC) | `127.0.0.1` |
| Port | `3307` |
| Database | `jamoon_laundry` |
| App user | `jamoon` / `jamoon` |
| Root user | `root` / `root` |

Example with a local MySQL client:

```text
Host: 127.0.0.1
Port: 3307
User: jamoon
Password: jamoon
Database: jamoon_laundry
```

> These are development credentials defined in `docker-compose.yml`. Change them before any shared deployment.

---

## 8. Reset the database (re-import the SQL)

The SQL runs **only when the volume is empty**. To start fresh:

```powershell
docker compose down -v
docker compose up -d
```

If you edited `jamoon_laundry.sql`, use the same two commands.

To import a change without wiping everything, run the SQL manually:

```powershell
docker compose exec -T db mariadb -uroot -proot jamoon_laundry < .\some_change.sql
```

(On Windows PowerShell, if the redirect misbehaves, copy the file into the container first with `docker cp`.)

---

## 9. Changing ports

If **8000** is already used, edit `docker-compose.yml`:

```yaml
web:
  ports:
    - "8001:80"   # then open http://localhost:8001
```

If **3307** is already used:

```yaml
db:
  ports:
    - "3308:3306"
```

Then:

```powershell
docker compose up -d
```

---

## 10. Optional: run without Docker

The app needs the web server DocumentRoot to point at `public/`, because `public/index.php` is the front controller.

**PHP built-in server (quickest):**

```powershell
$env:DB_HOST="127.0.0.1"
$env:DB_USERNAME="root"
$env:DB_PASSWORD=""
$env:DB_NAME="jamoon_laundry"
php -S localhost:8000 -t public
```

**XAMPP Apache:** create a virtual host whose `DocumentRoot` is `D:\Laundry-Management-System\public`, or temporarily change Apache's `DocumentRoot` to that folder, then restart Apache. MySQL must have `jamoon_laundry` imported from `jamoon_laundry.sql`.

Database settings live in `app/Config/config.php` and fall back to XAMPP defaults (`localhost`, `root`, empty password). The `DB_HOST`, `DB_NAME`, `DB_USERNAME`, and `DB_PASSWORD` environment variables override them.

---

## 11. Troubleshooting

| Symptom | Fix |
|---|---|
| `port is already allocated` | Change the host port in `docker-compose.yml` (Section 9) and run `docker compose up -d`. |
| Tables missing / empty | The volume already existed when the SQL was supposed to run. Run `docker compose down -v` then `docker compose up -d`. |
| `Service Temporarily Unavailable` (DB error page) | Check `docker compose ps` and `docker compose logs db`. Ensure `db` is healthy. |
| Login fails for `admin@jamoon` | Use exactly `admin@jamoon` / `jamoon&@jamoon`. The ampersand is part of the password. |
| Images/uploads fail | Confirm `assets/images/machines` and `assets/images/profiles` exist and are writable. On Windows with Docker, the bind mount is normally writable. |
| White screen | Run `docker compose logs -f web`; `php-uploads.ini` enables `display_errors` for development. |
| Non-ASCII text looks garbled in PowerShell | Console encoding issue only; the DB and browser use `utf8mb4`. Query via a SQL client or the browser. |
| Changes to PHP/CSS/JS not visible | Hard-refresh the browser. The folder is bind-mounted; no rebuild needed. |
| Dockerfile/php.ini changes ignored | Rebuild: `docker compose up -d --build`. |
| Need to stop everything and free ports | `docker compose down`. Add `-v` only if you also want to delete the DB data. |

---

## 12. Security notes for this local setup

- The seeded `admin@jamoon` and `user@test` accounts are intended for **development only**. Admin access now comes from `users.role = 'admin'` in the database (no hardcoded login); change the admin password from the Profile page.
- CSRF protection is enforced for every POST. Forms include a hidden `_csrf` field; the layout injects a CSRF meta tag and a `fetch` wrapper that adds `X-CSRF-Token` to POST requests. Invalid/missing tokens get a JSON `403` for AJAX or a redirect with a flash message for normal forms.
- PHP sessions are stored in the named volume `php_sessions` (`/var/lib/php/sessions`), so logins survive `docker compose up --force-recreate web`.
- DB credentials (`root/root`, `jamoon/jamoon`) and port mappings are for **local use only**.
- Before exposing the app, at minimum:
  1. move admin authentication to the `users.role` column,
  2. hash the admin password,
  3. use strong DB passwords and remove hardcoded credentials,
  4. keep uploaded files out of the executable web root.

---

## 13. Code cleanup applied

- Comments were removed across PHP, JS, CSS, HTML, and SQL using a tokenizer-based pass (safe for PHP strings/heredocs and SQL executable `/*! ... */` directives).
- Only genuinely useful comments were kept: the `connectDB.php` file header and a `SECURITY` note in `booking.php`.
- `connectDB.php` was made environment-aware (Docker + XAMPP).
- `washing_machines.status` enum was extended with `Out of service` and `In use`, which the admin code uses.
- PHP lint and page smoke tests were run after cleanup; the stripped SQL was re-imported into a scratch database successfully.
- The application was rewritten into an MVC structure under `app/` with a single front controller at `public/index.php`; Apache now serves `public/` as the document root.
- The previous procedural pages were moved to `legacy/` for reference.
- Added `ON UPDATE CASCADE` to `bookings_ibfk_1` so profile username changes work.
- Fixed the dashboard revenue query typo (`Completed`).
- Set MariaDB to `+07:00` so DB `NOW()` and PHP `Asia/Bangkok` agree during booking-window checks.

> A backup of the pre-cleanup project is at `C:\Users\Dell\AppData\Local\Temp\opencode\laundry-backup` (temporary).
