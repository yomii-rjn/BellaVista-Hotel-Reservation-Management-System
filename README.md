# Bella Vista Hotel & Events Place

Complete PHP 8 + MySQL hotel management system with three portals: **Guest**,
**Front Desk (Receptionist)**, and **Super Admin**.

## 1. Install

1. Copy the whole `bella_vista` folder into `C:\xampp\htdocs\` so you get
   `C:\xampp\htdocs\bella_vista\index.php`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open <http://localhost/phpmyadmin> -> **Import** -> choose `bella_vista_db.sql` -> **Go**.
   That creates the database `bella_vista_db`, every table, the settings, the rooms, the
   sample gallery, and the three default accounts.
4. Open <http://localhost/bella_vista/>.

If your MySQL root user has a password, set it in `db.php` (the `new mysqli(...)` line).
Nothing else needs to change.

## 2. Default accounts

| Portal | URL | Username | Password |
|---|---|---|---|
| Guest | `/guest/guest_login.php` | `guest` | `Guest2026!` |
| Front desk | `/receptionist/receptionist_login.php` | `receptionist` | `Reception2026!` |
| Super admin | `/superadmin/login.php` | `superadmin` | `BellaVista2026!` |
| Manager PIN | room deactivation, system settings | - | `583741` |

Change every password after the first sign-in. Staff passwords expire every 90 days
(configurable) and the user is forced to set a new one before reaching the dashboard.

## 3. What each portal does

**Guest** - sign up (first name, last name, email, username, password, confirm password,
age with minimum-age check), sign in with username *or* email, forgot-password flow,
dashboard (current reservations, upcoming stays, payment status, outstanding balance),
browse rooms with photos and inclusions, book with dates / guest count / Terms checkbox /
full-or-partial payment, printable receipt with QR code, account settings, change password,
logout.

**Front desk** - operational dashboard (total reservations, today's arrivals, today's
departures, in-house guests, available/occupied rooms, pending reservations, pending
payments), reservation list with filters and search, manage reservation (edit guest, change
dates, reassign room with availability check, record payment, verify online payment,
check-in, check-out, cancel with reason, overstay charge), walk-in booking with live
estimate, QR scanner (camera + manual code), printable receipt.

**Super admin** - dashboard (revenue today/week/month/year, outstanding balances,
occupancy, reservation statistics, staff activity), staff accounts (add, edit, reset
password, activate/deactivate, activity log), rooms & venues (add/edit, photo upload,
photo removal, deactivate/reactivate with manager PIN), hotel information (name, tagline,
description, contact, email, address, logo, gallery photos), reports (daily / weekly /
monthly / yearly / custom range, CSV export, printable), system rules and requirements
(minimum age, check-in and check-out times, max guests, payment deadline, partial payment
percentage, password expiry and warning, cancellation policy, terms and conditions,
manager PIN).

## 4. Folder map

```
bella_vista/
  index.php                  public home page (hotel info, gallery, rooms, availability)
  terms.php                  public Terms & Conditions (reads system_settings)
  terms_content.php          shared terms text helper
  db.php                     the only database connector
  bella_vista_db.sql         database: schema + seed data
  includes/
    init.php                 settings, session, helpers, guards, uploads
    layout.php               dashboard shell (sidebar, header, footer)
    change_password_page.php shared change-password screen
  css/                       auth.css, dashboard.css (unchanged design)
  guest/                     guest portal
  receptionist/              front desk portal
  superadmin/                administrator portal
  uploads/                   room photos, hotel photos, guest IDs (.htaccess blocks PHP)
```

## 5. Rules implemented

* Email and username are unique (database unique keys + friendly messages).
* Passwords: minimum 8 characters, at least one letter and one number, hashed with bcrypt.
* Password expiry is configurable; expired users are redirected to change password before
  any dashboard page loads.
* Room availability is checked against overlapping `pending`, `confirmed`, and `checked_in`
  reservations before any booking is saved - no double bookings.
* A partial payment must be at least the configured percentage before a booking confirms.
* A reservation can be **confirmed while partially paid**, as long as the initial payment
  was received.
* Every confirmed reservation gets a unique reference (`BV-YYMMDD-####`) and a unique
  QR token. The QR contains only the token, never personal data.
* Receipts are only produced from recorded reservations and show masked guest contact
  details on the guest copy.
* Cancellation records a mandatory reason and frees the room.
* Room statuses: `available`, `reserved`, `occupied`, `cleaning`, `maintenance`.
  Check-in sets occupied, check-out sets cleaning.
* Uploads accept JPG / PNG / WEBP up to 3 MB and are stored outside executable paths.
* Receptionist accounts cannot reach super admin pages (separate guards per role).

## 6. Notes

* Payments are **recorded**, not processed. Guests declare a GCash / bank / cash payment and
  the front desk verifies it. To add a real gateway, drop the provider callback into
  `receptionist/manage_reservation.php`.
* Password recovery generates a one-hour reset link and shows it on screen because XAMPP has
  no mail server. Replace that line with `mail()` or PHPMailer when you have SMTP.
* Rooms with `is_active = 0` are hidden from guests but keep their history.


## 7. Version 6 (current)

Three portals, same look, plus:

* Per-portal sessions - the guest, front desk and admin can be signed in at the same time in one browser
  and none of them logs the others out. 8 hour lifetime kept alive while in use.
* Terms and Conditions as an overlay (page stays visible behind it), required before any booking is
  confirmed - guest, walk-in and re-booking.
* Room/venue "View more" pages with photo galleries (Super Admin > Room Photos).
* Six-property carousel on the home page, live-updating hotel history section.
* Three-step booking with a summary before confirmation, GCash QR + reference or card at the desk.
* Printable receipts with logo, and a guest profile with photo, booking/payment history and receipts.
* Front desk Payments queue with one-click verification, duplicate protection and instant status sync.
* Super Admin: logo management (used everywhere), hotel history CRUD, payment settings (GCash QR,
  instructions, optional gateway keys), room photo galleries, system health panel.

New tables/columns are added by `repair_database.php` (or `upgrade_v6.php`) - nothing is dropped and your
existing data stays as it is. See `FIXES_v6.md` for details and `TEST_v6.md` for the test list.


### v6.1 notes

* Sign in once after upgrading: the session cookie name/path changed, so the first page after the
  update asks for a sign-in one last time. Every sign-in after that is remembered for 30 days per
  device and portal, and `session_check.php` reports exactly what the session is doing.
* `dashboard.css` now themes bootstrap's `.card`, `.form-control`, `.table`, `.btn-primary`, alerts and
  badges, so no screen can fall back to a white background.


## 8. Version 6.3 (current)

Bright, calm palette; a Terms pop-up that really blocks the booking until the
confirmation box is ticked; and one System Logo page in Super Admin that feeds
every portal, both sign-in screens and the receipts. See `FIXES_v6.3.md`.



## 9. Version 9 (current)

* Three room categories only: Standard Room, Family Room, Event Hall.
* One payment path for the desk — Cash, Card and GCash — with the reservation balance kept in sync.
* Hotel Profile and Our Story on one screen; the tab label bug is fixed.
* GCash settings reduced to the QR, account name, number and instructions.
* Super admin dashboard: verification queue, money received by period, revenue by method,
  system health and a full database report.
* Mountain palette across every portal (css/mountain.css).
* Homepage trimmed: no availability panel, no Good to Know card.

Run `upgrade_v9.php` once after copying the folder. See `FIXES_v9.md`.
