# CLIVES Catering Management System

Official database-driven Catering Management System for **CLIVES Catering** (*"A Creative Catering"*, Est. 2002).

## Features

- **Public Guest Catering Portal (`public/index.php`)** — No registration or login required:
  - Client classification for **Government** (`BIR`, `PGO`, `PHO`, `DepEd`, `BJMP`, `Other`) and **Non-Government** (`Birthday`, `Wedding`, `Anniversary`, `Baptism`, `Reunion`, `Private party`, `Corporate event`, `Other`).
  - Jollibee-inspired category-based **Official CLIVES Food Catalog** with interactive dish selection.
  - Catering packages, event schedule/venue details, and instant booking reference confirmation (`public/booking-confirmation.php`).
- **Admin-Only Management Portal (`public/admin/`)**:
  - Secure admin-only login (`login.php`), password recovery (`forgot-password.php` / `reset-password.php`), and logout (`logout.php`).
  - No public client registration or client login.
  - Manage bookings & event schedules, food categories & dishes, and administrator accounts (`dashboard.php`).

## Quick Setup

1. **Import the MySQL schema:**
   ```bash
   mysql -u root < database/schema.sql
   ```
2. **Create the initial Admin account (CLI only):**
   ```bash
   php database/create_admin.php "Clives Admin" "admin@clivescatering.com" "+63 912 345 6789" "AdminPass!2026"
   ```
3. **Run the PHP development server:**
   ```bash
   php -S localhost:8000 -t public
   ```
4. Open `http://localhost:8000` for the public catering portal, or `http://localhost:8000/admin/login.php` for the administrator portal.
