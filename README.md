# Luma — Salon Booking & Management System

A complete, production-style booking system for a single hair & beauty salon, built with **Laravel 13, MySQL, Tailwind CSS and Alpine.js**.
It covers the whole business: a marketing landing page with live online booking, a staff admin panel with calendar and checkout, and SQL-powered business reports.

> **Demo / portfolio project.** This is not a real product or a live business. "Luma Hair & Beauty" is a fictional salon, and every customer, booking and invoice is generated sample data. Demo logins use the password `password`.

![Landing page](docs/screenshots/01-landing-hero.png)

## Features

### For customers (public website)
- **Landing page**: services & prices by category, team, reviews, opening hours, location.
- **4-step online booking**: pick one or more services → stylist (or "any available") → date & time → details.
- **Real-time availability**: only slots that actually fit are shown (opening hours, stylist shift, time off, holidays, existing bookings, service duration + cleanup buffer, minimum notice).
- **Confirmation page + email** with a private link to **reschedule or cancel** (until a configurable cut-off, e.g. 12 h before).
- **Reminder email the day before** (hourly job, idempotent).
- Mobile-first, spam honeypot, rate limiting.

### For the salon (admin panel)
- **Role-based access**: Owner (everything), Receptionist (front desk), Stylist (own schedule only).
- **Day calendar** with one column per stylist, shifts, time off and live "now" line.
- **Bookings**: search & filters, walk-in/phone bookings, confirm / complete / no-show / cancel, reschedule, full activity log.
- **Checkout & invoices**: editable line items, % or fixed discount, tax, **split payments** (card + cash…), partial payments, printable invoice / PDF, void with reason.
- **Automatic stylist commission** per invoice line (pro-rata after discount).
- **Customers (CRM)**: visits, lifetime spend, favourite service, no-shows, notes (allergies, preferences).
- **Setup**: services & categories, staff profiles, weekly schedules with split shifts, time off, opening hours, closed days, booking rules, user accounts, website reviews & gallery.
- **Audit log**: who changed what (status changes, price edits, voids, logins).

### Reports (all calculated in SQL)
- KPIs with % change vs previous period: revenue, average ticket, completed visits, new clients, **chair utilization**, no-show & cancellation rate, online share.
- Revenue trend, top services, **new vs returning clients**, **stylist performance & commission**, payment methods, **busiest-times heatmap**, **win-back list** of lapsed regulars.
- CSV export for every table.

## Screenshots

| | |
|---|---|
| ![Booking](docs/screenshots/04-booking-time.png) | ![Dashboard](docs/screenshots/05-dashboard.png) |
| ![Calendar](docs/screenshots/06-calendar.png) | ![Reports](docs/screenshots/07-reports.png) |
| ![Checkout](docs/screenshots/10-checkout.png) | ![Invoice](docs/screenshots/11-invoice.png) |
| ![Staff schedule](docs/screenshots/09-staff-schedule.png) | ![Mobile booking](docs/screenshots/12-mobile-booking.png) |

## Technical highlights

- **No double bookings, even under concurrency.** `BookingService` re-checks the slot inside a DB transaction after locking the stylist row (`SELECT … FOR UPDATE`), so two people clicking the same slot at the same second can't both win.
- **Availability engine** (`app/Services/AvailabilityService.php`): eligible stylists for a multi-service booking in one `GROUP BY … HAVING COUNT(DISTINCT service_id) = n` query; all busy intervals (bookings + time off) in one `UNION ALL` query; classic interval-overlap test `A.start < B.end AND A.end > B.start`.
- **Reports** (`app/Services/ReportService.php`): conditional aggregation (`SUM(status = 'completed')`), derived tables for first-visit cohorts, `TIMESTAMPDIFF` for utilization, `DATE_FORMAT` bucketing with zero-filled series, `NOT EXISTS` for the win-back list. No N+1 queries.
- **Price snapshots**: booking and invoice lines store the name/price at the time of sale, so changing a price never rewrites history.
- **Shared-hosting friendly**: no queue worker, no Redis, no symlinks; uploads go to `public/uploads`; reminders can be triggered by any external cron service hitting a secret URL.
- **Tested**: 29 feature tests (PHPUnit, real MySQL) covering slot calculation, overlaps, time off, notice period, concurrency guard, reschedule, checkout maths, split payments, permissions, public booking, cancellation cut-off, reminders and report totals.

## Database

20 tables, normalized, with foreign keys and indexes for the hot queries (`bookings(staff_id, start_at, end_at)` for overlap checks, `bookings(start_at, status)` for calendar and reports).

![ERD](docs/erd.png)

## Run locally

Requirements: PHP 8.3+, Composer, MySQL 8 / MariaDB 10.6+, Node 20+.

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# set DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env
php artisan migrate --seed        # base setup + ~13 months of demo data
php artisan serve
```

Open http://localhost:8000. Admin: http://localhost:8000/login

| Role | Email | Password |
|---|---|---|
| Owner | owner@lumasalon.test | password |
| Receptionist | frontdesk@lumasalon.test | password |
| Stylist | maya@lumasalon.test | password |

For a real salon set `SALON_DEMO_MODE=false` and seed only the base setup: `php artisan db:seed --class=SalonSeeder`.

Run the tests (uses a separate `salon_test` MySQL database, see `phpunit.xml`):

```bash
php artisan test
```

## Scheduled jobs

- With cron: `* * * * * php artisan schedule:run` (sends reminders hourly).
- Without cron (shared hosting): set `SALON_CRON_KEY` in `.env` and let a free service such as cron-job.org call `https://your-site/cron/reminders?key=YOUR_KEY` every hour.

## Project structure

```
app/Services/AvailabilityService.php   free-slot calculation
app/Services/BookingService.php        create / reschedule / cancel with locking
app/Services/ReportService.php         all report SQL
app/Services/Notifier.php              emails + email_logs
app/Http/Controllers/SiteController.php        public site & self-service
app/Http/Controllers/Admin/*                   admin panel
resources/js/booking.js                booking wizard (Alpine.js)
resources/views/booking/_wizard.blade.php      wizard UI shared by site & admin
database/seeders/DemoDataSeeder.php    realistic demo history
tests/Feature/*                        feature tests
```
