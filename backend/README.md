# UIU Clearance — Backend

PHP + MySQL backend. Provides:

- **Authentication** — bcrypt password hashing, session-based login, role guards, CSRF tokens, login audit log.
- **Database schema** — `users`, `documents`, `login_audit`, `clearance_requests`, `clearance_remarks`, `emergency_requests`, `notifications`, `certificates`, `activity_log` tables.
- **Document upload + download** — students upload PDF / JPG / PNG; files are stored in `backend/uploads/<user_id>/<random-hex>` and recorded in the `documents` table. Admins and VC can download any document.
- **Clearance workflow** — students apply per department; admins approve / hold / reject / block with optional remarks; VC issues certificates once all 5 departments are approved.
- **Emergency requests** — students submit urgent requests with optional supporting documents; admins and VC decide.
- **Notifications** — in-app feed for every workflow event.
- **User management** — VC manages students and admins; admin manages only students.

## Folder Layout

```
backend/
├── config/
│   └── db.php                PDO connection (env-driven with dev defaults)
├── includes/                 Pure-function helpers (no HTML)
│   ├── session.php           session_start + require_login / require_role / require_role_any
│   ├── auth.php              login_user, logout_user, current_user, csrf_token, csrf_check
│   ├── upload.php            save_uploaded_file — validates type/size, moves file
│   ├── flash.php             one-shot flash messages
│   ├── layout.php            shared layout helpers (flash_banner, status_badge, unread count)
│   └── notifications.php     notify() + log_activity() helpers
├── actions/                  POST endpoints (no HTML output)
│   ├── login.php
│   ├── logout.php
│   ├── signup-student.php
│   ├── signup-faculty.php
│   ├── upload-document.php
│   ├── download-document.php
│   ├── student-submit-clearance.php
│   ├── student-submit-emergency.php
│   ├── admin-update-clearance.php
│   ├── admin-update-emergency.php
│   ├── admin-create-student.php
│   ├── admin-delete-user.php
│   ├── vc-create-admin.php
│   ├── vc-update-admin.php
│   ├── vc-reset-password.php
│   ├── vc-issue-certificate.php
│   └── mark-notification-read.php
├── sql/
│   ├── 01-create-db.sql      CREATE DATABASE + dedicated app user
│   ├── schema.sql            core tables (users, documents, login_audit) + seed VC/admin
│   ├── 02-extend-schema.sql  workflow tables (clearance, emergency, notifications, certs, activity)
│   └── 03-seed-test-data.sql 3 students + 3 admins + 1 extra VC, all with password Test@1234
├── uploads/                  Per-user uploaded files (gitignored, 0755)
└── data/                     Local DB dumps / backups (gitignored)
```

## One-Time Setup

### 1. Install MySQL + the PHP MySQL driver

```bash
sudo apt update
sudo apt install -y mysql-server php-mysql
sudo systemctl enable --now mysql
```

Confirm the driver is loaded:

```bash
php -m | grep -i pdo_mysql
# pdo_mysql
```

### 2. Create the database and a dedicated app user

```bash
sudo mysql < backend/sql/01-create-db.sql
```

This creates the `uiu_clearance` database and a dedicated `uiu_app` user.

> Change the password in `01-create-db.sql` before running. If you change it, also update `.env` (see step 3) or the defaults in `backend/config/db.php`.

### 3. (Optional) Create a `.env` file

```bash
cp .env.example .env
# then edit .env and set DB_PASS to the password you used above
```

`backend/config/db.php` reads these via `getenv()`. If you don't create `.env`, the dev defaults (`127.0.0.1`, `uiu_clearance`, `uiu_app`, `devpass`) are used.

### 4. Import the schema + extension

```bash
mysql -u uiu_app -p uiu_clearance < backend/sql/schema.sql
mysql -u uiu_app -p uiu_clearance < backend/sql/02-extend-schema.sql
```

### 5. (Optional) Load test data

```bash
mysql -u uiu_app -p uiu_clearance < backend/sql/03-seed-test-data.sql
```

This creates 9 accounts (3 students, 4 admins, 2 VCs) all with the shared password `Test@1234`, plus 15 clearance requests, 1 emergency request, 8 notifications, and 3 activity-log entries.

### 6. Increase PHP upload limits (optional, for the 100 MB cap)

Edit `/etc/php/8.3/cli/php.ini` (CLI) and `/etc/php/8.3/apache2/php.ini` (apache):

```
upload_max_filesize = 100M
post_max_size       = 110M
```

Restart Apache / FPM if applicable.

## Running Locally

```bash
cd UIU_Clearence
php -S localhost:8000
```

Then visit <http://localhost:8000> — it redirects to `auth/login.php`.

## Endpoints Reference

### Auth
- `POST /backend/actions/login.php` — log in
- `POST /backend/actions/logout.php` — log out
- `POST /backend/actions/signup-student.php` — student self-registration
- `POST /backend/actions/signup-faculty.php` — faculty self-registration

### Student
- `POST /backend/actions/upload-document.php` — upload PDF/JPG/PNG
- `GET  /backend/actions/download-document.php?id=N` — download (student's own, or any if staff)
- `POST /backend/actions/student-submit-clearance.php` — apply per department
- `POST /backend/actions/student-submit-emergency.php` — submit urgent request

### Admin
- `POST /backend/actions/admin-update-clearance.php` — Approve / Hold / Reject / Block
- `POST /backend/actions/admin-update-emergency.php` — Approve / Reject emergency
- `POST /backend/actions/admin-create-student.php` — admin (or VC) creates a student
- `POST /backend/actions/admin-delete-user.php` — admin deletes students; VC can delete anyone except self / last VC

### VC
- `POST /backend/actions/vc-create-admin.php`
- `POST /backend/actions/vc-update-admin.php`
- `POST /backend/actions/vc-reset-password.php` — generates a one-time visible temp password
- `POST /backend/actions/vc-issue-certificate.php` — issues `CLR-YYYY-NNNNN-XXXX`

### Notifications
- `POST /backend/actions/mark-notification-read.php` — `id=N` or `id=all`

## Security Notes

- **Passwords** are hashed with `PASSWORD_BCRYPT` (default cost). Plaintext is never stored.
- **CSRF** tokens are generated per session and validated on every state-changing POST. Hidden input is `<input type="hidden" name="csrf" value="...">`.
- **SQL** — all queries use PDO prepared statements. No string interpolation.
- **Uploads** are validated via `finfo` (real MIME), capped at `UPLOAD_MAX_MB`, and stored with a random hex name (no extension) inside `backend/uploads/<user_id>/`.
- **Sessions** use `httponly` and `samesite=Lax` cookies. Session ID is regenerated on successful login.
- **Login audit** records every attempt (success + fail) with email, IP, and timestamp.
- **Role guards** — every action uses `require_role()`, `require_role_any()`, or `require_login()`. Self-deletion is blocked for VC, as is deleting the last active VC.
- **Downloads** enforce a per-user ownership check (students can only download their own docs; staff can download any).
