# Backend Sprint Plan — PHP + PostgreSQL (Neon)

> [!NOTE]
> **PostgreSQL on Neon (Instructor-Approved):** This codebase uses **PHP 8.3 + PostgreSQL** via PDO (`pgsql:` with `sslmode=require`) hosted on **Neon**, instead of local MySQL/XAMPP.

---

## Tech Stack

| Layer | Technology |
|---|---|
| **Language** | PHP 8.x (CLI & built-in server, no frameworks) |
| **Database** | PostgreSQL (Neon cloud shared DB) |
| **DB Access** | PDO (`pdo_pgsql`, prepared statements, `ATTR_EMULATE_PREPARES => false`) |
| **Sessions & Auth** | `$_SESSION` (`HttpOnly`, `SameSite=Lax`) + DB-backed 30-day `remember_tokens` |
| **Email** | PHPMailer via Composer + Gmail SMTP (`config/mail.php`) |
| **Avatars / Media** | Sprint 1 avatars stored as validated base64 data URLs in `users.avatar_url`; Sprints 2 & 4 report/L&F photos via cloud storage (e.g. Cloudinary/Supabase) or local uploads |
| **Frontend** | Vanilla HTML5, CSS3, JavaScript (`views/*.php` + `public/js/*.js`) |

---

## Actual Project Structure

```text
MIU-Campus-One/
├── index.php                          ← Root redirect (logged-in → role home, guest → views/index.php)
├── composer.json / composer.lock      ← PHPMailer dependency
├── .gitignore                         ← Excludes config/database.php, config/mail.php, vendor/
├── config/                            ← Local credentials (ignored by git — get from team)
│   ├── database.php                   ← Database::get() PDO singleton (Neon SSL)
│   └── mail.php                       ← getMailer() PHPMailer SMTP helper
├── middleware/
│   └── auth.php                       ← requireAuth(), requireRole(), requireApiAuth(), requireApiRole(), Remember Me tokens
├── models/
│   └── User.php                       ← User table queries & User::toSessionArray()
├── utils/
│   └── validation.php                 ← Shared email, password strength, student ID, faculty & role validators
├── includes/                          ← HTTP JSON backend endpoints (called via fetch('/includes/...'))
│   ├── login-handler.php              ← [Sprint 1 ✅] POST login + optional Remember Me
│   ├── register-handler.php           ← [Sprint 1 ✅] POST student registration + optional Remember Me
│   ├── logout-handler.php             ← [Sprint 1 ✅] POST destroy session + clear Remember Me token
│   ├── forgot-password-handler.php    ← [Sprint 1 ✅] POST generate 6-digit OTP & send email
│   ├── reset-password-handler.php     ← [Sprint 1 ✅] POST verify OTP, update password, clear tokens
│   ├── profile-handler.php            ← [Sprint 1 ✅] GET profile; POST upload/remove avatar & notification prefs
│   ├── change-password-handler.php    ← [Sprint 1 ✅] POST change password (logged-in user)
│   ├── admin-users-handler.php        ← [Sprint 1 ✅] GET/POST/PUT/DELETE user CRUD (admin only)
│   ├── reports-handler.php            ← [Sprint 2] To be built
│   ├── report-comments-handler.php    ← [Sprint 2] To be built
│   ├── tasks-handler.php              ← [Sprint 3] To be built
│   ├── change-requests-handler.php    ← [Sprint 3] To be built
│   ├── notifications-handler.php      ← [Sprint 3] To be built
│   ├── team-handler.php               ← [Sprint 3] To be built
│   ├── dashboard-stats-handler.php    ← [Sprint 3/5] To be built
│   ├── lf-items-handler.php           ← [Sprint 4] To be built
│   ├── lf-moderate-handler.php        ← [Sprint 4] To be built
│   ├── lf-claims-handler.php          ← [Sprint 4] To be built
│   ├── map-handler.php                ← [Sprint 5] To be built
│   └── emergency-handler.php          ← [Sprint 5] To be built
├── sql/
│   ├── schema.sql                     ← Full PostgreSQL schema (15 tables + indexes)
│   ├── seed.sql                       ← 13 seed test accounts
│   └── seed-passwords.php             ← Hashes seed account passwords with bcrypt
├── public/                            ← Static CSS, JS & images
└── views/                             ← Protected & public PHP pages
```

---

## Teammate Setup (After `git pull`)

1. **Install PHP 8.3** and add `C:\php` to Windows `PATH`. Enable in `php.ini`:
   `pdo_pgsql`, `pgsql`, `openssl`, `fileinfo`, `mbstring`, `curl`.
   *(No local PostgreSQL installation is required when using the shared Neon database.)*
2. **Install dependencies:**
   ```powershell
   composer install
   ```
3. **Add private config files** (`config/database.php` and `config/mail.php`, shared privately — never commit to GitHub).
4. **Run locally:**
   ```powershell
   php -S localhost:8000
   ```
   Open `http://localhost:8000/`.

---

## Database Schema

The full PostgreSQL schema lives in [`sql/schema.sql`](sql/schema.sql) and is **already applied on Neon** (15 tables):
`users`, `password_resets`, `remember_tokens`, `reports`, `report_photos`, `report_comments`, `tasks`, `task_activity_log`, `change_requests`, `lf_items`, `lf_item_photos`, `lf_claims`, `notifications`, `buildings`, `emergency_contacts`.

> [!IMPORTANT]
> **Schema Adjustments Needed Before Sprints 2–5:**
> Compare [`sql/schema.sql`](sql/schema.sql) against existing frontend JS before coding each sprint:
> - **Sprint 2 (`reports` / `tasks`):** Frontend (`public/js/maintenance-data.js`, `views/admin-panel.php`) uses priority `'emergency'` (and categories like `Carpentry`, `Elevator`), while `schema.sql` currently checks `('low','medium','high','urgent')`. Update the `CHECK` constraint on Neon + `schema.sql`.
> - **Sprint 3 (`users` & `change_requests`):** Technicians in `maintenance-data.js` have `specialty`, `availability`, and `phone` (missing on `users`). `change_requests` also needs `manager_note` and matching `type` values (`resources`, `clarification`).
> - **Sprint 4 (`lf_items`):** Missing `item_type` (`lost` vs `found`) and `event_date` used by `public/js/lost-and-found.js`.
> - **Sprint 5 (`buildings` / map):** `buildings` uses `lat`/`lng`, whereas `public/js/map-data.js` and `public/js/emergency-map-data.js` use normalized `x`/`y` image coordinates (`0.0–1.0`), `placed`, and separate emergency exits.

---

## Sprint Breakdown (PHP + PostgreSQL)

### Sprint 1: Database, Auth & User Management — ✅ COMPLETED
**13 Story Points · M/L**

Implemented & verified against Neon:
- `config/database.php`, `config/mail.php`, `sql/schema.sql`, `sql/seed.sql`, `sql/seed-passwords.php`
- `middleware/auth.php`: `requireAuth()`, `requireRole()` (page redirects), `requireApiAuth()`, `requireApiRole()` (`401`/`403` JSON), and 30-day `remember_tokens` persistence
- `models/User.php` & `utils/validation.php`
- `includes/`: `login-handler.php`, `register-handler.php`, `logout-handler.php`, `forgot-password-handler.php`, `reset-password-handler.php`, `profile-handler.php` (read-only account details, DB-stored avatars, DB-stored notification preferences), `change-password-handler.php`, `admin-users-handler.php` (User CRUD + `is_active` toggle)
- All 16 protected `views/*.php` guarded with `middleware/auth.php` + `CURRENT_USER` injection + all session/logout `localStorage` replaced

---

### Sprint 2: Student Reports & Media Uploads — ⏳ NEXT
**8 Story Points · M · 4-5 Days**

#### Files to Create / Update
- `models/Report.php` — DB queries for `reports`, `report_photos`, `report_comments`
- `includes/reports-handler.php` — `GET` (student's own reports or filtered list) & `POST` (create report + upload up to 3 photos atomically)
- `includes/report-comments-handler.php` — `GET` / `POST` comments on a report
- Wire `views/report.php`, `views/my-reports.php`, `public/js/report.js`, `public/js/my-reports.js` (remove `campusone_reports` `localStorage`)

#### Key Pattern: Handler Auth & PostgreSQL Ticket ID
```php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

header('Content-Type: application/json');
$user = requireApiRole(['student', 'admin']);
$pdo  = Database::get();

// Sequential Ticket ID (PostgreSQL syntax)
$year = date('Y');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE EXTRACT(YEAR FROM created_at) = ?");
$stmt->execute([$year]);
$count    = (int) $stmt->fetchColumn() + 1;
$ticketId = sprintf('RPT-%s-%04d', $year, $count);
```

#### Complexity Notes
- Wrap report insert + `RETURNING id` + photo inserts inside `$pdo->beginTransaction()` / `commit()` / `rollBack()`.
- Store report photos in cloud object storage (Cloudinary/Supabase) so teammates and deployed environments share images without local disk drift.

---

### Sprint 3: Maintenance Operations & Manager Workflow
**21 Story Points · XL · 9-11 Days (Hardest)**

#### Files to Create / Update
- `models/Task.php` — Task, activity log, change request, and notification queries
- `includes/tasks-handler.php` — `GET` filtered list / single task + log, `POST` assign task, `PATCH`/`PUT` atomic status transition
- `includes/change-requests-handler.php` — `GET`, `POST` technician request, `PUT` manager approve/reject + note
- `includes/notifications-handler.php` — `GET` user notifications, `PATCH` mark read
- `includes/team-handler.php` & `includes/dashboard-stats-handler.php` — Technician workload & KPIs
- Wire `views/manager-dashboard.php`, `views/staff-dashboard.php`, `views/my-tasks.php`, `views/task-details.php`, `views/maintenance-team.php`, `public/js/maintenance-data.js`, `public/js/roles-data.js`

#### Key Pattern: Atomic Status Transition
```php
$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$newStatus, $taskId]);

    $pdo->prepare("UPDATE reports SET status = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$mappedReportStatus, $reportId]);

    $pdo->prepare("INSERT INTO task_activity_log (task_id, user_id, action, old_value, new_value) VALUES (?, ?, 'status_change', ?, ?)")
        ->execute([$taskId, $user['id'], $oldStatus, $newStatus]);

    $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)")
        ->execute([$notifyUserId, $title, $msg, 'task_update']);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
```

#### Complexity Notes
- Use `SELECT ... FOR UPDATE` when assigning tasks to prevent race conditions.
- Remember PostgreSQL native booleans (`PDO::ATTR_EMULATE_PREPARES => false`): bind `'true'` / `'false'` strings for `BOOLEAN` parameters (such as `is_read`).

---

### Sprint 4: Lost & Found Lifecycle
**13 Story Points · L · 6-7 Days**

#### Files to Create / Update
- `includes/lf-items-handler.php` — `GET` approved items (or all for L&F staff/manager), `POST` submit lost/found item + photos
- `includes/lf-moderate-handler.php` — `PATCH`/`PUT` approve/reject items (`requireApiRole(['lost-found-staff', 'lost-found-manager', 'admin'])`)
- `includes/lf-claims-handler.php` — `GET`, `POST` claim with proof, `PUT` approve claim + generate 6-char `pickup_code` + mark item `handed_over` + reject competing claims in a transaction
- Wire `views/lost-and-found.php`, `views/staff-lost-found.php`, `views/maneger-lost-found.php` and their JS files

---

### Sprint 5: Maps, Emergency Contacts & Final Hardening
**8 Story Points · M · 4-5 Days**

#### Files to Create / Update
- `includes/map-handler.php` — `GET` campus locations + emergency exits; `POST`/`PUT`/`DELETE` for `admin`
- `includes/emergency-handler.php` — `GET` active emergency contacts; `POST`/`PUT`/`DELETE` for `admin`
- Wire `views/map.php`, `views/emergency.php`, `views/admin-panel.php` (tasks/team/requests/maps/activity tabs), `public/js/map-data.js`, `public/js/emergency-map-data.js`, `public/js/campus-map.js`
- Add auth rate limiting, deployment environment variable support (`getenv(...)`) in `config/database.php` and `config/mail.php`, and ensure all user-supplied strings are escaped in DOM rendering.

---

## Connecting Frontend to Backend

Replace `localStorage` data reads/writes module by module with `fetch('/includes/...')`:

```javascript
// BEFORE (localStorage)
var reports = JSON.parse(localStorage.getItem('campusone_reports') || '[]');

// AFTER (PHP + Neon PostgreSQL API)
fetch('/includes/reports-handler.php?status=submitted')
  .then(function(res) { return res.json(); })
  .then(function(data) {
    if (data.success) renderReports(data.reports);
  });
```

---

## Total Effort Summary

| Sprint | Focus | Status | Story Points |
|---|---|---|---|
| **Sprint 1** | Database, Auth, Users, Profile, Avatars, Remember Me, Admin CRUD | ✅ Done | 13 SP |
| **Sprint 2** | Reports, Photos, Comments, Filtering | ⏳ Next | 8 SP |
| **Sprint 3** | Tasks, State Machine, Notifications, Dashboard Stats | Planned | 21 SP |
| **Sprint 4** | Lost & Found, Claims, Moderation, L&F Manager | Planned | 13 SP |
| **Sprint 5** | Maps, Admin Oversight, Rate Limiting, Deployment | Planned | 8 SP |
| **Total** | | | **63 SP** |
