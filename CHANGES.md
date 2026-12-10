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
