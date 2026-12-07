<div align="center">
  <img src="public/images/logo.svg" alt="SoforSeat Logo" width="76" height="76" />
  <h1>SoforSeat</h1>
  <p><strong>Bangladesh Multi-Operator Intercity Bus Ticketing &amp; Counter POS Platform</strong></p>

  <p>
    <a href="https://soforseat.hasancode.me" target="_blank">
      <img src="https://img.shields.io/badge/Live%20Demo-soforseat.hasancode.me-BE123C?style=for-the-badge&logo=googlechrome&logoColor=white" alt="Live Demo" height="28" />
    </a>
  </p>

  <p>
    <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" height="22" />
    <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" height="22" />
    <img src="https://img.shields.io/badge/Vue.js-3-4FC08D?style=flat-square&logo=vuedotjs&logoColor=white" alt="Vue 3" height="22" />
    <img src="https://img.shields.io/badge/Inertia.js-v3-9553E9?style=flat-square&logo=inertia&logoColor=white" alt="Inertia.js v3" height="22" />
    <img src="https://img.shields.io/badge/Tailwind%20CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS v4" height="22" />
    <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL" height="22" />
    <img src="https://img.shields.io/badge/DomPDF-3.1-DC2626?style=flat-square&logo=adobeacrobatreader&logoColor=white" alt="DomPDF" height="22" />
    <img src="https://img.shields.io/badge/SSLCommerz-Gateway-0F172A?style=flat-square" alt="SSLCommerz" height="22" />
  </p>
</div>

---

## Live Preview

- **Production / Demo URL:** [https://soforseat.hasancode.me](https://soforseat.hasancode.me)

---

## Demo User Credentials

All seeded accounts share the password **`password`**. You can sign in at `/login` using either **Phone** or **Email**.

| Role | Name | Phone | Email | Password | Dashboard URL |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Super Admin** | Platform Super Admin | `01711111111` | `admin@soforseat.test` | `password` | `/admin/dashboard` |
| **Operator Admin** | Hanif Operator Admin | `01722222222` | `operator@soforseat.test` | `password` | `/operator/dashboard` |
| **Counter Master** | Gabtoli Counter Master | `01733333333` | `counter@soforseat.test` | `password` | `/counter/dashboard` |
| **Passenger** | Demo Passenger | `01744444444` | `passenger@soforseat.test` | `password` | `/passenger/dashboard` |

> **Note:** Online booking and SSLCommerz checkout are restricted to **Passenger** accounts. Counter Masters issue walk-in cash tickets through `/counter/trips`.

---

## Key Features

### Public & Passenger Experience
- **Landing Page (`/`):** Faststart highway coach video showcase, custom searchable city selector (`SearchableSelect`), custom interactive calendar (`DatePicker`), popular highway corridors, trending Bangladesh destinations, and FAQ accordion.
- **Trip Search (`/trips/search`):** Custom illustrated night highway banner, 14-day horizontal date switcher, multi-criteria filters (AC/Non-AC, Coach Type, Departure Time slots, Bus Operators, Available Seats Only), sorting (`Price`, `Time`, `Seats`), and expandable Boarding/Dropping point schedules.
- **Modal Seat Selection & Atomic Locking:** Clicking **View Seats** opens an interactive SVG seat-map modal with 3-second live polling and 10-minute exclusive DB + Cache seat locks.
- **Checkout & E-Ticket:** SSLCommerz gateway integration, instant PNR generation (`SS-...`), printable E-Ticket (`/bookings/{id}/ticket`), and PDF ticket download (`/bookings/{id}/ticket/pdf`).
- **Passenger Hub (`/passenger/dashboard`, `/passenger/bookings`):** Next upcoming journey spotlight card, quick-book corridor shortcuts, spending summary, paginated booking history, and ticket cancellation.

### Counter Master POS
- **Counter Desk (`/counter/dashboard`):** Daily tickets issued, cash collected, seats sold, 7-day cash summary, responsive upcoming departures, and recent walk-in slip feed.
- **Shared Live Seat Locking (`/counter/trips/{id}/sell`):** Counter seat selection locks seats atomically in `trip_seats` (up to 8 seats per booking) and polls every 3 seconds so passengers and counter staff cannot select the same seat simultaneously.
- **Cash Slip & Manifest:** Instant PNR creation, cash payment logging, printable ticket slip, and searchable trip manifest.

### Operator Admin Portal
- **Analytics Dashboard (`/operator/dashboard`):** Gross ticket sales, online vs. counter channel breakdown, platform commission & net payout, seat occupancy gauge, 7-day sales trend chart, and live upcoming departures.
- **Operations Management:** Buses (with SVG seat-map preview supporting `2x2`, `2x1`, `1x2`, and 5-seat back rows), Counters, Routes, paginated Trip Schedules (`/operator/trips`), and Counter Staff accounts.

### Platform Super Admin
- **Control Center (`/admin/dashboard`):** Platform gross volume, online commission earnings, 7-day revenue trend, channel mix, operator settlement ledger, and recent bookings.
- **Governance:** Approve/suspend operators and set commission rates (`/admin/operators`), manage districts/hubs (`/admin/locations`), and manage users (`/admin/users`).

---

## Seeded Demo Dataset

Running the database seeder populates realistic Bangladesh intercity transport data:
- **Locations:** `36` Bangladesh districts & travel hubs
- **Operators:** `6` approved operators (*Hanif Enterprise*, *Shohagh Paribahan*, *Green Line Paribahan*, *Ena Transport*, *Soudia Coach Service*, *Desh Travels*)
- **Counters:** `121` terminal & city counters across Dhaka, Chattogram, Cox's Bazar, Sylhet, Rajshahi, Khulna, Rangpur, Barishal, and Mymensingh
- **Fleet:** `16` buses (`ac`, `non_ac`, `sleeper`, `double_decker`)
- **Routes:** `46` bidirectional intercity routes
- **Schedules:** `4,681` trips across the next **90 days** (`169,510` seats)

---

## Local Installation

### 1. Clone & Install Dependencies
```bash
git clone https://github.com/hasankhancode/soforseat.git
cd soforseat
composer install
npm install
```

### 2. Configure Environment
```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` with your database and SSLCommerz settings:
```env
APP_NAME=SoforSeat
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sofor_seat
DB_USERNAME=root
DB_PASSWORD=

SSLCZ_STORE_ID=your_store_id
SSLCZ_STORE_PASSWORD=your_store_password
SSLCZ_SANDBOX=true
```

### 3. Migrate & Seed Database
```bash
php artisan migrate --seed
```

### 4. Build & Run
```bash
npm run build
composer run dev
```
Visit `http://localhost:8000` in your browser.

---

## Testing & Verification

Run the SoforSeat feature test suite:
```bash
php artisan test tests/Feature/Admin tests/Feature/Counter tests/Feature/Operator tests/Feature/Passenger tests/Feature/Public
```

Build production assets:
```bash
npm run build
```

---

## Architecture Notes

- **Seat Concurrency:** `SeatLockService` uses pessimistic row locking (`lockForUpdate()`) inside database transactions combined with cache ownership keys to prevent double-booking across online and counter channels.
- **Role-Based Access:** Enforced via `UserRole` enum (`super_admin`, `operator_admin`, `counter_master`, `passenger`), route middleware (`role:...`), Policies, and FormRequest `authorize()` checks.
- **Pagination:** High-volume tables (`operator/trips`, `counter/trips`, `passenger/bookings`, `admin/users`, `admin/locations`, `operator/counters`, `operator/routes`) use Laravel `paginate(15)->withQueryString()` and a shared `<Pagination />` component.
