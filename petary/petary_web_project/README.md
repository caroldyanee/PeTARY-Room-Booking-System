# PeTARY Discussion Room Booking System — KMK3393

**Academic demonstration prototype** (not the official UNIMAS/PeTARY service).

## Requirements
- PHP **8.1+** with PDO MySQL, mbstring, sessions
- MySQL **8.0.16+** or compatible MySQL version supporting enforced CHECK constraints
- Apache or equivalent web server, e.g. a current XAMPP version
- Browser with JavaScript enabled

## Install (NEW database only)
1. Back up your original database. The bundled SQL is **not** a migration script; don't apply it over existing tables.
2. Import `database/petary_booking.sql` in phpMyAdmin (Import tab). It creates `petary_booking` and seven tables.
3. Copy the project folder to `C:\xampp\htdocs\petary_web_project` (Windows) or equivalent web root.
4. Copy `config.example.php` to **`config.php`**. Set your MySQL credentials, `base_path` (`/petary_web_project`) and timezone. Set `session_secure => true` in HTTPS hosting.
5. Visit `http://localhost/petary_web_project/index.php?page=register`, register a **student** account and sign in.
6. Create an admin account from the server command line. From the project directory run:
   `php scripts/create_admin.php admin@example.test "Project Admin"`
   You will be prompted for a new 12+ character password. Do **not** use your real university accounts in a shared demo.
7. Sign in with student and admin accounts in separate browser profiles. Create booking requests as student and approve/reject as admin.

## Included features
- Student: registration/login, room search and capacity filter, async availability check, booking request, reschedule pending booking, cancel, booking history, read notifications
- Admin: review and approve/reject requests, create/edit/deactivate/delete unused rooms, manage blocked periods, view all bookings
- Security: password_hash/password_verify, server-side role checks, CSRF tokens, session ID rotation, PDO prepared statements, foreign-key enforcement, ownership checking, booking transaction with per-room lock, output encoding
- UI: responsive CSS, modal forms, async Fetch API, status filtering, notification inbox

## Seven existing SQL entities
`role`, `user`, `room`, `booking`, `room_availability`, `booking_log`, `notification`.
This project uses the exact schema in the corrected SQL you uploaded.

## Testing checklist
1. Create student account; ensure passwords are hashes in MySQL.
2. Create booking for Room 1; expected `Pending` and a BOOKING_LOG row.
3. Try same room/date and overlapping time in another student account; expected rejection.
4. Login admin; approve booking; expected new log + user notification.
5. Try another overlapping booking after approval; expected rejection.
6. Cancel booking as its owner; expected `Cancelled`; another student may then book that slot.
7. Create blocked period; verify students cannot book that time.
8. Test unauthorized access: student must not access `?page=admin` or admin-only API actions.
9. Test UI at 375px, 768px and desktop widths.
10. Import SQL into a clean database and confirm all eight foreign keys using phpMyAdmin Designer.

## Important limits / next steps
- Booking requests are limited to a single date and end after start; **per-room operating hours, maximum booking length, limits per student, weekends/holidays and other actual PeTARY policies have NOT been verified**. Add those rules only after your team confirms the policy.
- In-browser notifications only. No email or SMS delivery.
- Student account registration does not verify university email ownership. For production, add email verification, forgot-password workflows and effective server-side login rate limiting.
- Keep `config.php` out of your repository. Public deployment requires HTTPS, a managed server, restricted DB account, protected configuration and proper production hardening.
- This is a working project starter, not a substitute for your group's testing. The project rubric requires an independent original schema, AI-use log, process flows, code explanation and individual defense. Document which code you understand and modify.
- DO NOT reuse passwords from the earlier SQL dump: those values were exposed in plain text.

## File organization
- `index.php` views: student dashboard/rooms/bookings/notifications and admin console
- `assets/style.css` responsive design
- `assets/app.js` filtering, dialogs and asynchronous Fetch operations
- `api.php` authenticated booking/admin endpoints
- `auth.php` registration, login and logout
- `bootstrap.php` PDO, session, CSRF, shared utilities
- `scripts/create_admin.php` CLI-only admin bootstrap
- `database/petary_booking.sql` corrected seven-table schema
