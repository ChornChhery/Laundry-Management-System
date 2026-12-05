# How to Run Jamoon Laundry on This PC

> Target machine: Windows laptop at `D:\Laundry-Management-System`
> Verified environment: **Docker Desktop 29.x** (PHP/MySQL/XAMPP are **not** installed)
>
> For architecture details see [ARCHITECTURE.md](ARCHITECTURE.md). For project background see [README.md](README.md).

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
| New user | use the **Sign up** form | (your choice, min 6 chars) |

> The seeded users `jame`, `jame1`, `jame2` have hashed passwords that are not documented. Register a new account or use the admin login.

---

## 2. What is in the Docker setup

| File | Purpose |
|---|---|
| `docker-compose.yml` | Defines the `web` and `db` services, ports, volume, and SQL auto-import. |
| `Dockerfile` | Builds `php:8.2-apache` with the `pdo_mysql` extension. |
| `php-uploads.ini` | Raises upload limits to 10 MB and enables dev error display. |
| `.dockerignore` | Keeps large media and `.git` out of the build context. |
| `connectDB.php` | Reads `DB_*` environment variables, falling back to XAMPP defaults. |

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

## 10. Optional: run without Docker (XAMPP)

`connectDB.php` still falls back to XAMPP defaults, so the same code works under XAMPP.

1. Install XAMPP (Apache + MySQL + PHP).
2. Copy this folder to `C:\xampp\htdocs\Laundry-Management-System`.
3. Start **Apache** and **MySQL** in the XAMPP Control Panel.
4. Open http://localhost/phpmyadmin, create database `jamoon_laundry` (collation `utf8mb4_unicode_ci`).
5. Import `jamoon_laundry.sql`.
6. Open http://localhost/Laundry-Management-System/.

XAMPP defaults used by the fallback:

```php
DB_HOST=localhost
DB_USERNAME=root
DB_PASSWORD=
DB_NAME=jamoon_laundry
```

> If you set `DB_*` environment variables, they override the fallback.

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
| Thai text looks garbled in PowerShell | Console encoding issue only; the DB and browser use `utf8mb4`. Query via a SQL client or the browser. |
| Changes to PHP/CSS/JS not visible | Hard-refresh the browser. The folder is bind-mounted; no rebuild needed. |
| Dockerfile/php.ini changes ignored | Rebuild: `docker compose up -d --build`. |
| Need to stop everything and free ports | `docker compose down`. Add `-v` only if you also want to delete the DB data. |

---

## 12. Security notes for this local setup

- The `admin` shortcut and credentials in `login.php` are intended for **development only**.
- DB credentials (`root/root`, `jamoon/jamoon`) and port mappings are for **local use only**.
- Before exposing the app, at minimum:
  1. move admin authentication to the `users.role` column,
  2. hash the admin password,
  3. add CSRF tokens to POST actions,
  4. use strong DB passwords and remove hardcoded credentials,
  5. keep uploaded files out of the executable web root.

---

## 13. Code cleanup applied

- Comments were removed across PHP, JS, CSS, HTML, and SQL using a tokenizer-based pass (safe for PHP strings/heredocs and SQL executable `/*! ... */` directives).
- Only genuinely useful comments were kept: the `connectDB.php` file header and a `SECURITY` note in `booking.php`.
- `connectDB.php` was made environment-aware (Docker + XAMPP).
- `washing_machines.status` enum was extended with `ไม่ใช้งาน` and `กำลังใช้งาน`, which the admin code uses.
- PHP lint and page smoke tests were run after cleanup; the stripped SQL was re-imported into a scratch database successfully.

> A backup of the pre-cleanup project is at `C:\Users\Dell\AppData\Local\Temp\opencode\laundry-backup` (temporary).
