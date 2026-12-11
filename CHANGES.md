# Changes in v5 (December 2026)

## Admin Reports rebuilt (`admin.php`)
- Period switch: 7 days, 30 days, 90 days, 12 months (monthly bars).
- Six KPIs: revenue (with % change vs the previous period), machine washes, pickup orders,
  average sale, no-show rate (bookings cancelled or never started), new customers.
- Charts (Chart.js, served locally): revenue per day/month split into machine washes and
  paid pickup orders; washes and orders over time; pickup orders by service; busiest hours.
- Machine performance table (washes, hours used, revenue, share of revenue) and top customers.
- **Export CSV** of the daily/monthly numbers (opens in Excel).
- Machine delete buttons removed from Reports (use the Machines page).
- The old reports view `app/Views/pages/admin.php` was removed.

# Changes in v4 (December 2026)

## Customer pages rebuilt
- **Home** (`app/Views/partials/user_home.php`): greeting, live countdown card, active pickup
  order, two clear choices (wash yourself / we wash it), "How it works" for new customers,
  machine grid with filter chips (free now, by size) and sort (price, speed, size).
  Busy machines show "free in X min"; your own machine shows "Manage".
- **Booking flow**: Choose → Confirm → Start → Done with a progress bar on every step.
  `booking.php` is a one-tap confirm page; `machine_status.php` shows a big ring timer
  (30-minute hold, then wash countdown), Start / Cancel buttons and a Done screen.
- **My orders** (`history.php`): one list for machine washes and pickups, tabs + status chips.
- **Profile**: photo preview, name / phone / email (new, saved to the database), password
  section, big Log out button.
- Shared header partial `app/Views/partials/user_header.php`.

## Admin rebuilt
- New admin layout with a sidebar (desktop) and bottom bar (phone):
  Dashboard, Machines, Orders, Users, Reports.
- **Dashboard** (`dashboard.php` for admins): revenue today vs yesterday, machines in use,
  open/unpaid pickup orders, customers; live machine board with countdowns; 7-day revenue
  chart; open pickup orders table; recent activity. Refreshes every minute.
  (The old admin home is still at `dashboard.php?legacy=1`.)
- **Machines** (`admin_machines.php`): searchable table, add / edit (with photo),
  out of service / back in service, remove.
- "Remove" now archives a machine (new status `Removed`) instead of only taking it out of
  service; its booking history is kept.

## Fixes
- Icons were drawn in the corner of their boxes: the icon font CSS loaded after the page CSS
  and overrode it. Fonts are now self-hosted and load first.
- "Schedule pickup" card text was white on light blue (unreadable).
- Elements with the `hidden` attribute were still shown on some pages.

## Speed
- PHP OPcache enabled (`php-performance.ini`): PHP no longer re-reads and re-compiles every
  file on every click. This matters most on Windows, where Docker reads `D:\` slowly.
- Gzip compression and browser caching for CSS, JS, images and fonts (`public/.htaccess`).
- No more external requests: Inter, Material Icons, Font Awesome and Chart.js are served from
  `public/assets/` instead of Google / CDNs.

# Changes in v3 (December 2026)

## New design (clean white)
- New `public/assets/css/jamoon-theme.css`, loaded last on every page by `App\Core\View`.
  It re-skins the whole app through the shared tokens: white background, one blue accent
  (#2563EB), Inter font, flat cards with light borders, 44px touch targets.
- Fixed status colours everywhere: green = Available, amber = Reserved/Waiting,
  blue = In use, gray = Out of service.
- Phones get a bottom navigation bar on every logged-in page
  (customers: Home, Book, Pickup, Orders, Profile; admins: Home, Users, Orders, Reports, Profile).
- Home: a blue "live laundry" card with a real countdown (30-minute start window, or wash
  time left) and progress bar, replacing the small self-service row.

## Admin user management (`/admin_users.php`)
- List of every account with role, status, bookings, orders, money spent and join date.
- Search plus role / status filters.
- Make admin / make customer, reset password, disable / enable account.
- Safety: you can't demote or disable yourself, and the last active admin can't be removed.
- Disabled accounts are logged out on their next page load and can't log in.
  Role changes take effect immediately (the session re-checks the account each request).
- New column `users.is_active` (added by `bin/migrate.php`).

# Changes in v2 (December 2026)

Everything below was tested against PHP 8.3 + MariaDB with the bundled SQL.

## Critical fixes

- **`jamoon_laundry.sql` failed to import** (`Duplicate entry '0' for key 'PRIMARY'`).
  `service_orders` rows were inserted before the table had a primary key/AUTO_INCREMENT,
  so both demo orders got id 0 and every history row pointed at order 0. On a fresh Docker
  volume the import stopped half way. The tables now declare their keys inline and the demo
  rows use explicit ids.
- **`bin/migrate.php`** repairs an existing database without wiping it (rebuilds the broken
  service tables, adds new columns, fixes foreign keys, hashes plain-text passwords).
- **Hardcoded admin login removed.** `AuthService` no longer accepts `admin@jamoon` by string
  comparison; admin access comes from `users.role`. The seed admin password is now a bcrypt
  hash (same password as before). Old plain-text rows are hashed on first login.

## Booking security / correctness

- `start_washing` used `username`, `washing_time` and `machine_name` sent by the browser.
  Anyone could start another user's booking or set any wash length. Now all three come from
  the session and the database.
- `handle_expired_booking` let any logged-in user end anyone's booking at any time. Now only
  the owner (or an admin) and only when the time has really run out.
- One active booking per user (before, one account could reserve every machine).
- New **Cancel booking** button for a reserved machine that has not started.
- `bookings.amount` stores the price at booking time, so revenue reports no longer change
  when an admin edits a machine's price.
- `booking.php` without `?machine=` printed PHP warnings; it now redirects to the dashboard.

## Admin

- Machines set to "Out of service" disappeared for good; admins now still see them and can
  set them back to Available.
- Can't delete / change status / rename a machine while a customer is using it.
- Renaming a machine or changing its serial failed with a foreign-key error when it had
  bookings; foreign keys now use `ON UPDATE CASCADE`.
- Capacity / price / wash time are validated (no more raw SQL errors); WebP images allowed.
- Orders page: payment status (unpaid / paid / refunded) can be updated, logged in history.
  Cancelled orders cannot be reopened; drop-off orders can't be set to "Out for delivery".

## Accounts

- Usernames limited to 3-50 characters of letters, numbers and `@ . _ -` (a username such as
  `';alert(1);//` was echoed raw into JavaScript: stored XSS).
- Changing password or username on the Profile page requires the current password; new
  passwords must be 6+ characters; profile pictures max 5 MB.
- Session cookie is `HttpOnly` + `SameSite=Lax`.

## Routing

- `/page/` (trailing slash) redirects to `/page`, and `/admin/orders` redirects to
  `/admin_orders.php`; nested URLs broke every relative link, image and stylesheet.
