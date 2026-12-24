# StayNest — Smart Hostel and Student Management System

**StayNest** is a complete visual, architectural, and functional redesign of the open-source [HostelHub](https://github.com/K-Manoj18/HostelHub.git) project, built strictly with **Core PHP 8+, MySQL, PDO, HTML5, CSS3, Bootstrap 5, Vanilla JavaScript, jQuery, and AJAX** — ready to run directly on **XAMPP** without npm or any external build server.

---

## 1. Local XAMPP Installation Instructions

1. Install **XAMPP** (PHP 8.0+ recommended) and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy the `StayNest` folder into your XAMPP web root:
   ```text
   C:\xampp\htdocs\StayNest\
   ```
3. Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
4. Import [`database/staynest_db.sql`](database/staynest_db.sql). This creates the `staynest_db` database, all 20 relational tables, 14 hostel rooms across 3 wings, and a complete 7-day mess menu.
5. *(Optional)* Copy `config/.env.example` to `config/.env` (or `staynest.env` outside the web root) if your MySQL user/password differs from the default (`root` / empty password).
6. Open your browser and visit:
   ```text
   http://localhost/StayNest/
   ```

---

## 2. Local Demo Accounts

On the very first page load when `users` is empty, `config/database.php` automatically seeds realistic **fictional** demo records using PHP `password_hash()`:

| Role | Email | Password |
|---|---|---|
| **Administrator** | `admin@staynest.edu` | `Admin@123` |
| **Warden** | `warden@staynest.edu` | `Warden@123` |
| **Student** | `student@staynest.edu` | `Student@123` |
| Additional Students | `ananya@staynest.edu`, `rohan@staynest.edu`, `priya@staynest.edu` | `Student@123` |

---

## 3. Complete Feature List (Original + New Modules)

### Preserved & Improved HostelHub Features
- Role-based authentication & redirects (`student`, `warden`, `admin`)
- Student academic admission application & approval
- Hostel accommodation application & transactional room allocation
- Simulated fee payment tracking & printable receipts
- Leave application & approval workflow
- Room change requests with atomic occupancy updates
- Student profile view/update & password change
- Room CRUD & maintenance status management
- Staff account management

### Newly Implemented Modules (A–J)
- **A. Smart Room Availability Map** — Wing, floor, and type filters via AJAX; green (Available), red (Occupied), yellow (Maintenance) badges with text labels; bed-level tracking preventing duplicate bed assignments.
- **B. Complaint Management** — Categories (`Electrical`, `Water`, `Cleaning`, `Internet`, `Furniture`, `Security`, `Other`), priority levels, image upload validation, tracking IDs, status workflow (`Pending → In Progress → Resolved`), staff responses, and post-resolution student ratings.
- **C. Digital Leave & Gate Pass** — Departure/return dates, destination, emergency contact, warden approval/rejection, unique verification code (`GP-XXXXXXXX`), expiry validation, and printable gate pass.
- **D. Hostel Mess Management** — Weekly Breakfast/Lunch/Snacks/Dinner menu, admin editing, AJAX meal ratings (1–5 stars) and feedback, live average scores.
- **E. Visitor Management** — Restricted warden/admin visitor registration, student linkage, relationship, ID proof type, approval, entry/exit timestamps.
- **F. Attendance Management** — Daily roll call (`Present`, `Absent`, `On Leave`), monthly student attendance percentage, date filters, CSV export.
- **G. Notification Centre** — Persistent notifications for room allocations, fee updates, leaves, complaints, and announcements; unread badge count and jQuery AJAX mark-read without full reload.
- **H. Fee Management** — Course/hostel fee breakdown, due reminders, verification workflow (`Pending Verification → Success/Failed`), printable receipts, monthly collection summary, CSV export.
- **I. Lost & Found** — Report lost/found items with photos, search/filter, ownership claim submissions, admin/warden verification, and Returned tracking.
- **J. Room Change Requests** — Pick preferred available room, provide reason, atomic transactional room transfer with automatic bed slot reassignment.

---

## 4. Database Relationships (`staynest_db`)

- `users` (1) → (1) `student_profiles`
- `users` (1) → (N) `admissions`, `hostel_applications`, `fee_payments`, `leave_applications`, `room_requests`, `complaints`, `attendance`, `notifications`, `mess_ratings`, `visitors`, `lost_found_items`, `activity_logs`, `password_resets`
- `hostel_rooms` (1) → (N) `hostel_applications` with unique `(room_id, bed_number)` preventing duplicate bed assignments
- `hostel_rooms` (1) → (N) `room_requests` (current and requested rooms)
- `mess_menu` (1) → (N) `mess_ratings` (unique per user/meal/day)
- `lost_found_items` (1) → (N) `lost_found_claims`
- `login_attempts` tracks recent failed logins for rate limiting

### Non-Destructive Migrations
- `database/migrations/001_from_hostelhub_to_staynest.sql` — Safely extends an existing HostelHub database copy without dropping existing data.
- `database/migrations/002_add_indexes_and_constraints.sql` — Adds lookup performance indexes.

---

## 5. Security Enhancements
- Removed hardcoded production credentials from the cloned HostelHub `config/database.php`
- Strictly PDO prepared statements (`EMULATE_PREPARES => false`)
- `password_hash()` / `password_verify()`
- `session_regenerate_id(true)` on login + inactivity timeout (`SESSION_TIMEOUT_SECONDS`)
- CSRF tokens on all state-changing forms & AJAX POST endpoints
- Login rate limiting (`5` failed attempts / `10` min lockout)
- Server-side input validation + `htmlspecialchars()` escaping via `e()`
- Role-based access control (`requireRole()`) returning proper `403.php`
- Safe image upload validation (`finfo` MIME check, 3 MB limit, randomized filename, script execution blocked via `uploads/.htaccess`)

---

## 6. Testing Report & Environment Notes

- **PHP Syntax Validation:** Executed `php -l` on all **69 PHP files** using PHP `8.3.37` CLI → **0 syntax errors**.
- **Redirect Audit:** Fixed a relative-path redirect edge case in `warden/announcements.php`.
- **Database / Browser E2E Note:** XAMPP (`C:\xampp`) and a running MySQL server are **not installed** in this Windows environment, so live MySQL query execution, end-to-end browser workflow clicking, and viewport screenshots (375px / 768px / 1366px / 1920px) could **not** be executed here. Once copied into `C:\xampp\htdocs\StayNest\` and imported in phpMyAdmin, verify each workflow against the checklist in this README.

---

## 7. Attribution
StayNest is an enhanced local fork inspired by [HostelHub](https://github.com/K-Manoj18/HostelHub.git). See [`LICENSE_ATTRIBUTION.md`](LICENSE_ATTRIBUTION.md).
