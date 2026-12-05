# Jamoon Laundry — System Architecture

> Companion to [README.md](README.md) and [RUNNING.md](RUNNING.md).
> This document describes how the system works today and the **recommended best design** for evolving it.

---

## 1. Executive summary

Jamoon Laundry is a **server-rendered PHP 8 web application** backed by **MariaDB/MySQL**, packaged for local use with **Docker Compose** (and optionally XAMPP). Users register/login, view washing machines, book one, and start a wash within a 30-minute window. Admins manage machines, users, and usage/revenue statistics.

The current code is intentionally simple: each page (`dashboard.php`, `booking.php`, …) is a **page controller** that mixes PHP logic, SQL, HTML, CSS, and JavaScript. It works, but the recommended target is a lightweight **layered MVC** structure (Section 13).

---

## 2. System overview

| Aspect | Current implementation |
|---|---|
| Language | PHP 8.2 (procedural, page-per-file) |
| Database | MariaDB 11.4 / MySQL 8 compatible |
| DB access | PDO with prepared statements |
| Auth | PHP sessions + `password_hash` / `password_verify` |
| Realtime | AJAX polling + client-side countdown timers (no WebSocket) |
| Frontend | Server-rendered HTML + vanilla JS, several hand-written CSS files |
| Packaging | Docker Compose (`web` + `db`) or XAMPP |
| File storage | Local `assets/images/...` inside the web root |
| Tests | None |

---

## 3. Technology stack

```text
Browser
  └─ HTML5, CSS3 (style.css … style5.css), vanilla ES6 JavaScript, Chart.js
Web server
  └─ Apache 2.4 (Docker: php:8.2-apache) / XAMPP Apache
Application
  └─ PHP 8.2, PDO (pdo_mysql), PHP sessions
Database
  └─ MariaDB 11.4 (Docker) / MySQL 5.7+ (XAMPP)
Container
  └─ Docker Compose: web :8000 -> 80, db :3307 -> 3306
```

---

## 4. High-level component architecture

```mermaid
flowchart TD
    User["User / Admin browser"] -->|HTTP :8000| Apache["Apache + PHP 8.2"]
    Apache --> Pages["Page controllers<br/>index, login, dashboard, booking,<br/>machine_status, history, profile, admin"]
    Pages --> PDO["PDO / prepared statements"]
    PDO --> DB[("MariaDB<br/>jamoon_laundry")]
    Pages --> FS["Local file storage<br/>assets/images/{machines,profiles}"]
    Pages -->|HTML + inline CSS/JS| User
    Pages -->|JSON responses| JS["AJAX polling / fetch"]
    JS --> Pages

    subgraph Docker Compose
        Apache
        DB
    end
```

**Key idea:** every `.php` page is both the router and the controller for that URL. There is no framework, no autoloader, and no shared layout — each page re-implements session checks, DB queries, and the "expire old bookings" update.

---

## 5. Deployment / runtime topology (current PC)

```mermaid
flowchart LR
    subgraph Host["Windows laptop"]
        Browser["Browser"]
        subgraph Compose["Docker Compose: laundry-management-system"]
            Web["web<br/>php:8.2-apache<br/>localhost:8000 -> 80"]
            DB[("db<br/>mariadb:11.4<br/>localhost:3307 -> 3306")]
        end
        SQL["jamoon_laundry.sql<br/>mounted read-only"]
    end
    Browser -->|http://localhost:8000| Web
    Web -->|PDO: db:3306| DB
    SQL -. "first run only" .-> DB
```

- The DB volume (`db_data`) persists data.
- `jamoon_laundry.sql` is executed **only when the volume is empty** (Docker entrypoint behavior).
- `app/Config/config.php` reads `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME` from the environment, falling back to XAMPP defaults (`localhost`, `root`, empty password). `app/Core/Database.php` creates the PDO connection.

---

## 6. Data model

```mermaid
erDiagram
    users ||--o{ bookings : "username"
    machine_types ||--o{ washing_machines : "serial_number"
    washing_machines ||--o{ bookings : "machine_name"

    users {
        int id PK
        varchar username UK
        varchar password
        varchar email UK
        varchar full_name
        varchar phone
        varchar profile_image
        varchar profile_picture
        enum role "user | admin"
        timestamp created_at
        timestamp updated_at
    }

    machine_types {
        varchar serial_number PK
        decimal capacity
        decimal price_per_use
        int washing_time
        timestamp created_at
    }

    washing_machines {
        varchar machine_name PK
        varchar serial_number FK
        varchar machine_images
        enum status
    }

    bookings {
        int id PK
        varchar booking_reference UK
        varchar username FK
        varchar machine_name FK
        datetime booking_date
        datetime start_time
        datetime end_time
        enum usage_status
        timestamp created_at
        timestamp updated_at
    }
```

### Table notes

| Table | Purpose | Notes |
|---|---|---|
| `users` | Accounts and profiles | `username` and `email` unique; `role` is `user`/`admin`. Admin row may still hold a legacy plaintext password (login has a hardcoded admin check). |
| `machine_types` | Machine model/spec catalogue | PK is `serial_number`; stores capacity, price per use, wash minutes. |
| `washing_machines` | Physical machines | `serial_number` FK → `machine_types`; `status` drives the UI and booking rules. |
| `bookings` | Booking transactions | `username` FK → `users.username`, `machine_name` FK → `washing_machines.machine_name`, both `ON DELETE CASCADE`. The "active" booking is the one whose `usage_status` is `รอเริ่มทำงาน` or `กำลังทำงาน`. |

---

## 7. Core request / booking lifecycle

```mermaid
sequenceDiagram
    autonumber
    actor U as User
    participant D as dashboard.php
    participant B as booking.php
    participant M as machine_status.php
    participant DB as MariaDB

    U->>D: GET dashboard.php (session)
    D->>DB: SELECT machines + active bookings
    D-->>U: Machine cards (available / waiting / working)

    U->>B: GET booking.php?machine=LG
    B->>DB: SELECT machine + active booking
    B-->>U: Booking page + countdown

    U->>B: POST action=create_booking
    B->>DB: BEGIN
    B->>DB: SELECT ... FOR UPDATE (status='ว่าง')
    alt machine available
        B->>DB: INSERT booking (usage_status='รอเริ่มทำงาน')
        B->>DB: UPDATE machine status='รอเริ่มทำงาน'
        B->>DB: COMMIT
        B-->>U: JSON success + booking_reference
    else machine busy
        B->>DB: ROLLBACK
        B-->>U: JSON error
    end

    Note over U,DB: User has 30 minutes to start the wash.
    U->>M: POST action=start_washing (booking_reference)
    M->>DB: Validate ownership + 30-min window (FOR UPDATE)
    M->>DB: UPDATE booking start/end + usage_status='กำลังทำงาน'
    M->>DB: UPDATE machine status='กำลังทำงาน'
    M-->>U: JSON success

    loop Poll every 15–30 s
        U->>M: POST action=get_status / update_machine_status
        M->>DB: Read status, expire finished bookings
        M-->>U: JSON status + timers
    end

    Note over DB: If 30 min pass without start → booking 'ไม่เสร็จ', machine 'ว่าง'.<br/>If end_time passes → booking 'เสร็จสิ้น', machine 'ว่าง'.
```

### Where business rules live today

| Rule | Location(s) |
|---|---|
| 30-minute start window | `booking.php`, `machine_status.php`, `dashboard.php`, `history.php` (duplicated) |
| Expire waiting/working bookings | Same four files, each on page load |
| Booking creation transaction + row lock | `booking.php` (`FOR UPDATE`) |
| Start wash validation | `machine_status.php` (`start_washing`) |
| Admin CRUD | `dashboard.php` (add/edit/delete/toggle) and `admin.php` (soft delete, filtered stats) |

---

## 8. State machines

### Machine status (`washing_machines.status`)

```mermaid
stateDiagram-v2
    state "ว่าง (Available)" as Available
    state "รอเริ่มทำงาน (Waiting)" as Waiting
    state "กำลังทำงาน (Working)" as Working
    state "เสร็จสิ้น (Finished)" as Finished
    state "ไม่เสร็จ (Incomplete)" as Incomplete
    state "ไม่ใช้งาน (Out of service)" as Out
    state "กำลังใช้งาน (manual in-use)" as Manual

    [*] --> Available
    Available --> Waiting : create_booking
    Waiting --> Working : start_washing (within 30 min)
    Waiting --> Available : 30-min timeout (booking 'ไม่เสร็จ')
    Working --> Available : end_time reached (booking 'เสร็จสิ้น')
    Available --> Out : admin soft delete
    Out --> Available : admin restore / toggle
    Available --> Manual : admin toggle_status
    Manual --> Available : admin toggle_status
```

### Booking status (`bookings.usage_status`)

```mermaid
stateDiagram-v2
    state "รอเริ่มทำงาน (Waiting)" as Waiting
    state "กำลังทำงาน (Working)" as Working
    state "เสร็จสิ้น (Finished)" as Finished
    state "ไม่เสร็จ (Incomplete)" as Incomplete

    [*] --> Waiting : create_booking
    Waiting --> Working : start_washing
    Waiting --> Incomplete : 30-min window elapsed
    Working --> Finished : end_time reached
    Working --> Incomplete : cancelled / invalid start
```

> Note: `washing_machines.status` also contains `Empty` and `กำลังใช้งาน` in the enum used by the current code/admin UI.

---

## 9. Module / file map

### Implemented MVC (current)

| File | Layer | Responsibility |
|---|---|---|
| `public/index.php` | Front controller | Defines paths, boots the app, registers routes, dispatches. |
| `public/.htaccess` | Web server | Rewrites non-file requests to `index.php`. |
| `app/bootstrap.php` | Bootstrap | PSR-4 autoloader + session start. |
| `app/Config/config.php` | Config | Environment-aware DB/app config. |
| `app/Core/` | Infrastructure | `Router`, `Database`, `Auth`, `Session`, `Request`, `Response`, `View`, `Csrf`. |
| `app/Controllers/` | Controllers | `Page`, `Auth`, `Dashboard`, `Booking`, `MachineStatus`, `History`, `Profile`, `Admin`. |
| `app/Services/` | Services | `AuthService`, `BookingService`, `MachineService`. |
| `app/Repositories/` | Repositories | `UserRepository`, `MachineRepository`, `BookingRepository`, `StatsRepository`. |
| `app/Views/pages/` | Views | HTML pages rendered by `View::render()`. |
| `public/assets/` | Presentation | CSS, JS, images, video. |
| `jamoon_laundry.sql` | Data | Schema + seed data. |
| `legacy/` | Reference | Pre-rewrite procedural pages and extracted logic. |

### Pre-rewrite page map (moved to `legacy/`)

| File | Layer (before rewrite) | Responsibility |
|---|---|---|
| `index.php` | Public page | Landing page with background video and login CTA. |
| `login.php` | Auth controller | Registration (hashed password) + login. Hardcoded admin shortcut, otherwise `password_verify`. Creates session. |
| `dashboard.php` | Page controller + admin API | Session gate; machine listing; admin POST actions (`delete`, `toggle_status`, `edit`, `add_machine`, image upload); `get_machine` JSON; admin KPIs; auto-expire bookings. |
| `booking.php` | Page controller + API | Machine detail; `create_booking` transaction; auto-expire; countdown timers; AJAX to `machine_status.php`. |
| `machine_status.php` | Page controller + API | Live machine/booking view; `start_washing`, `handle_expired_booking`, `get_status`, `update_machine_status`; auto-expire. |
| `history.php` | Page controller | User booking history with client-side filters; auto-expire. |
| `profile.php` | Page controller | Change password, upload profile picture, rename username (updates bookings + session). |
| `admin.php` | Admin controller + API | Admin-only panel; soft delete machine; `get_filtered_data` analytics by time/user; user/machine/usage reports. |
| `about.php` | Public page | Static about page. |
| `finish.html` | Static page | Post-wash completion page. |
| `connectDB.php` | Infrastructure | PDO connection + `testDatabaseConnection()` / `getDatabaseInfo()` helpers. Reads env vars with XAMPP fallback. |
| `admin_scripts.js` | Admin UI | Fetch calls to `admin.php` (delete, filtered data) and UI behaviour. |
| `style.css`, `style1.css` … `style5.css`, `admin_styles.css` | Presentation | Page-specific CSS (significant duplication). |
| `jamoon_laundry.sql` | Data | Schema + seed data (4 users, 6 machines, sample bookings). |
| `Dockerfile`, `docker-compose.yml`, `php-uploads.ini`, `.dockerignore` | Infrastructure | Local Docker stack (see RUNNING.md). |

### HTTP / JSON endpoints (inside existing pages)

| Method | URL / action | Purpose |
|---|---|---|
| POST | `login.php` (`sign_up` / `sign_in`) | Register / login. |
| POST | `dashboard.php` `action=add_machine` | Add machine type + machine + image. |
| POST | `dashboard.php` `action=edit` | Edit machine type/machine + optional image. |
| POST | `dashboard.php` `action=delete` | Soft-delete machine. |
| POST | `dashboard.php` `action=toggle_status` | Manually change machine status. |
| GET | `dashboard.php?get_machine=NAME` | Fetch machine JSON (admin). |
| POST | `booking.php` `action=create_booking` | Create booking (transaction + lock). |
| POST | `machine_status.php` `action=get_status` | Poll live status. |
| POST | `machine_status.php` `action=start_washing` | Start the wash. |
| POST | `machine_status.php` `action=update_machine_status` | Expire finished bookings. |
| POST | `machine_status.php` `action=handle_expired_booking` | Mark expired booking incomplete/finished. |
| POST | `admin.php` `action=delete_machine` | Soft-delete machine. |
| POST | `admin.php` `action=get_filtered_data` | Filtered analytics (time/user). |
| POST | `profile.php` | Update password / avatar / username. |

---

## 10. Security model (as implemented)

| Control | Status |
|---|---|
| SQL injection | Mitigated via PDO prepared statements in all repositories, including bound parameters for admin filters. |
| Password storage | `password_hash(PASSWORD_DEFAULT)` for registered users. Legacy/admin rows may be plaintext; login has a hardcoded admin credential check. |
| Session auth | `session_start()` via `App\Core\Session`; `App\Core\Auth` centralizes login/logout and guards. |
| Admin authorization | `App\Core\Auth::isAdmin()` checks the `admin` role and the `admin@jamoon` legacy account. |
| CSRF | `App\Core\Csrf` infrastructure exists but is **not enforced** yet. |
| XSS | Mixed: many views still `echo` values without `htmlspecialchars`. Needs auditing. |
| File upload | Profile avatar checks MIME type; machine image upload does **not** validate type/size beyond PHP limits. |
| Secrets | Admin credentials hardcoded in `app/Services/AuthService.php`; DB config is env-aware with XAMPP fallback. |

---

## 11. Current architecture assessment

### Strengths
- Simple to understand and deploy; no framework or build step.
- Core booking mutation uses a transaction and `SELECT ... FOR UPDATE`, so double-booking is mostly prevented.
- Prepared statements are used in most user-facing queries.
- Clean separation of the four domain tables; foreign keys and unique constraints are in place.
- Docker packaging makes it reproducible.

### Weaknesses
- **Fat page controllers**: SQL + business rules + HTML + CSS + JS in one file (`dashboard.php` is ~2,200 lines).
- **Duplicated logic**: booking-expiry SQL is copy-pasted in 4+ pages; status transitions scattered.
- **No CSRF, no centralized auth/role guard, no consistent output escaping.**
- **Admin is a username string**, and admin credentials are hardcoded; the seeded admin password is plaintext.
- **No tests, linting, migrations, or CI.**
- **Polling-based realtime** (15–30 s) instead of push; timers run client-side and can drift.
- **CSS duplication** across `style*.css`; large inline `<style>`/`<script>` blocks.
- **Known code bug**: `dashboard.php` used `'เสร้จสิ้น'` (misspelled) in the admin revenue query; fixed to `'เสร็จสิ้น'` in the MVC rewrite.
- Uploaded files live under the web root with executable-script risk if misconfigured.

### Resolved by the MVC rewrite

- Fat page controllers were split into controllers → services → repositories.
- Shared booking-expiry logic is centralized in `BookingRepository::expireStale()`.
- Auth/role guards are centralized in `App\Core\Auth`.
- Dashboard revenue typo was fixed.
- Server-side username rename now works via `ON UPDATE CASCADE` on `bookings_ibfk_1`.
- MariaDB and PHP now share the `+07:00` / `Asia/Bangkok` timezone.
- Legacy procedural files were moved to `legacy/`.

---

## 12. Recommended best design (chosen)

### Decision: lightweight Layered MVC (not a full framework rewrite)

For this project's size and educational context, the **best next design** is a **framework-less layered MVC** with a single front controller, a small service/repository layer, and environment-based config. It fixes the maintainability and security problems without the cost/learning curve of a full Laravel migration.

```text
Request
  └─ public/index.php            (front controller)
       └─ Core\Router            (maps URI -> Controller@method)
            └─ Controller        (HTTP in/out, validation, auth/CSRF)
                 └─ Service      (business rules: booking window, state transitions)
                      └─ Repository (all SQL, PDO prepared statements)
                           └─ MariaDB
```

### Why this is the best fit

| Criterion | Layered MVC | Keep procedural | Full Laravel |
|---|---|---|---|
| Effort to adopt | Medium | Very low | High |
| Maintainability | High | Low | Very high |
| Testability | High | Very low | High |
| Security built-in | Add small Core helpers | Manual | Excellent |
| Matches current skills | Yes (plain PHP) | Yes | Learning curve |
| Deployment complexity | Low | Lowest | Medium |

**Chosen: Layered MVC.** Keep procedural code only for tiny static pages; move all domain logic into services/repositories.

### Target folder structure

```text
laundry-management-system/
├── public/                     # document root (only this is web-exposed)
│   ├── index.php               # front controller
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── uploads/                # moved outside executable scope if possible
├── src/
│   ├── Config/                 # env loading (DB_*, APP_ENV)
│   ├── Core/                   # Router, Request, Response, View, Session, Auth, CSRF, Database
│   ├── Controllers/            # AuthController, DashboardController, BookingController,
│   │                           # MachineController, AdminController, ProfileController
│   ├── Services/               # BookingService, MachineService, AuthService, StatsService
│   ├── Repositories/           # UserRepository, MachineRepository, BookingRepository
│   ├── Models/                 # lightweight entities/value objects
│   └── Views/                  # layouts/, partials/, pages/
├── database/
│   ├── migrations/             # versioned schema changes
│   └── seeds/                  # demo users/machines
├── tests/                      # PHPUnit: services (state machine) + repositories
├── .env.example
├── composer.json
├── Dockerfile
└── docker-compose.yml
```

### Layer responsibilities

| Layer | Owns | Must not |
|---|---|---|
| Front controller / Router | URL → controller mapping, bootstrap | Contain SQL |
| Controller | Request parsing, auth/CSRF, validation, response | Contain business rules |
| Service | Booking window, status transitions, transactions, invariants | Emit HTML or SQL strings |
| Repository | SQL + PDO, row → entity mapping | Decide business rules |
| View | HTML/CSS/JS rendering, escaping | Query the DB |
| Core | DB connection, session, auth, CSRF, error handling | Page-specific logic |

### Key improvements the target design enables

1. **One source of truth** for the 30-minute expiry and status transitions (`BookingService`), called from any page or a scheduled command.
2. **CSRF tokens** and a single `Auth::requireUser()` / `Auth::requireAdmin()` guard.
3. **Role-based admin** (`users.role = 'admin'`) instead of a username string; remove hardcoded admin credentials.
4. **Consistent escaping** in views; remove inline SQL from templates.
5. **Migrations + seeds** instead of a monolithic `.sql` dump.
6. **Automated tests** for the booking state machine (the riskiest part).
7. **Optional realtime upgrade**: replace polling with SSE or WebSocket (e.g., Ratchet/Soketi) once the service layer is in place.

### Phased migration roadmap

| Phase | Work | Risk |
|---|---|---|
| 1 | Add `.env` config, `Core/Database`, `Auth`, `CSRF`; remove hardcoded admin; hash admin password. | Low |
| 2 | Extract SQL into repositories; create `BookingService` and centralize expiry. | Medium |
| 3 | Add front controller + router; convert pages to controllers + views. | Medium |
| 4 | Move assets under `public/`; extract inline CSS/JS; consolidate stylesheets. | Low |
| 5 | Add PHPUnit tests (booking/state machine), lint, CI. | Low |
| 6 | Replace polling with SSE/WebSocket; add structured logging/monitoring. | Higher |

---

## 13. Known issues to fix (independent of redesign)

1. `dashboard.php` admin revenue query uses `'เสร้จสิ้น'` instead of `'เสร็จสิ้น'`.
2. Admin authentication relies on a hardcoded username/password and a username string check.
3. No CSRF protection on POST actions (`booking`, `dashboard`, `admin`, `profile`, `machine_status`).
4. Machine image upload lacks MIME/extension validation.
5. Booking-expiry SQL is duplicated across pages — drift risk.
6. Inconsistent output escaping (XSS risk) in views.
7. Uploaded files are stored inside the web root.
8. No automated tests or migrations.

---

## 14. Glossary

| Term | Meaning |
|---|---|
| Available (`ว่าง`) | Machine can be booked. |
| Waiting (`รอเริ่มทำงาน`) | Booked; user has 30 minutes to start. |
| Working (`กำลังทำงาน`) | Wash in progress until `end_time`. |
| Finished (`เสร็จสิ้น`) | Wash completed normally. |
| Incomplete (`ไม่เสร็จ`) | Booking expired without starting, or cancelled. |
| Out of service (`ไม่ใช้งาน`) | Soft-deleted/hidden machine. |
