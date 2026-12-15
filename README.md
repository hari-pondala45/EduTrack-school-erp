# EduTrack — School ERP Attendance Correction & Approval System

EduTrack is a multi-school Laravel ERP web application built for managing **student attendance correction requests**, **principal approvals/rejections**, **strict school and class isolation**, and **immutable audit logging**.

---

## Key Features

- **Multi-School Isolation (Server-Enforced):** Two independent schools (*Sunrise Public School* and *Green Valley High School*) share the application while every query, policy, and route enforces strict `school_id`, `role`, and `class_id` boundaries.
- **Role-Based Dashboards & Workflows:**
  - **Teacher Workspace:** View assigned class attendance, filter by class/date/status/student, submit attendance correction requests with live current-vs-proposed preview, and track approval/rejection outcomes.
  - **Principal Governance Workspace:** Review school-scoped pending requests, inspect side-by-side status comparisons, approve or reject with mandatory rejection reasons, and inspect the permanent audit log.
- **Atomic Concurrency-Safe Approval Engine:** Uses `DB::transaction()` + `SELECT ... FOR UPDATE` (`lockForUpdate()`) and a unique constraint on `decision_logs.correction_request_id` to prevent duplicate or competing approvals.
- **Immutable Audit History:** Every approval and rejection creates an append-only `decision_logs` record capturing requester, decider, old/proposed/final status, reason, and timestamps.
- **Premium Enterprise SaaS UI:** Bootstrap 5 + custom CSS theme with navy/royal-blue palette, floating CSS 3D geometric login showcase, count-up KPI stats, Chart.js analytics, animated status badges, confirmation modals, toast notifications, responsive mobile drawer, and `prefers-reduced-motion` support.

---

## Technology Stack

| Layer | Technology |
| :--- | :--- |
| Backend Framework | PHP 8.3 + Laravel 13 |
| Database | MySQL 8.0 (InnoDB) |
| Frontend | Laravel Blade + Bootstrap 5.3 + Bootstrap Icons |
| Charts & Interactivity | Chart.js 4.4 + Vanilla JavaScript |
| Styling | Custom Enterprise CSS + CSS 3D Transforms |
| Validation & Auth | Laravel Form Requests, Session Auth, Policies, Role Middleware |
| Automated Testing | PHPUnit 12 |

---

## Requirements

- PHP `>= 8.3` with `pdo_mysql`, `mysqli`, `openssl`, `mbstring`, `curl`, `fileinfo`, `zip`, `pdo_sqlite`
- Composer `>= 2.x`
- MySQL `>= 8.0`

---

## Installation & Setup

1. **Clone the repository**
   ```bash
   git clone <your-github-repo-url> EduTrack-School-ERP
   cd EduTrack-School-ERP
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Create MySQL database and configure `.env`**
   ```sql
   CREATE DATABASE edutrack_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
   Update `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=edutrack_erp
   DB_USERNAME=root
   DB_PASSWORD=your_mysql_password
   ```

5. **Run migrations and seed demo data**
   ```bash
   php artisan migrate --seed
   ```

6. **Start the local development server**
   ```bash
   php artisan serve
   ```
   Visit `http://127.0.0.1:8000`.

---

## Demo Account Credentials

All seeded demo accounts use the common password: **`Password@123`**

### School A — Sunrise Public School (`SPS`)
| Role | Name | Email | Assigned Scope |
| :--- | :--- | :--- | :--- |
| Principal | Dr. Ananya Sharma | `principal.sunrise@edutrack.test` | Sunrise Public School |
| Teacher | Rajesh Verma | `teacher.sunrise@edutrack.test` | Grade 10 - Section A |
| Teacher | Meera Nair | `teacher2.sunrise@edutrack.test` | Grade 10 - Section B |

### School B — Green Valley High School (`GVHS`)
| Role | Name | Email | Assigned Scope |
| :--- | :--- | :--- | :--- |
| Principal | Mr. Vikram Reddy | `principal.greenvalley@edutrack.test` | Green Valley High School |
| Teacher | Priya Kulkarni | `teacher.greenvalley@edutrack.test` | Grade 9 - Section A |
| Teacher | Arjun Deshmukh | `teacher2.greenvalley@edutrack.test` | Grade 9 - Section B |

---

## Running Automated Tests

```bash
php artisan test
```

Test suites included in `tests/Feature/`:
- `AuthenticationTest.php` — Login, role redirects, invalid credentials, guest protection, logout
- `SchoolIsolationTest.php` — Cross-school read/write isolation for teachers and principals
- `RolePermissionTest.php` — Role boundaries and unassigned-class isolation
- `CorrectionRequestTest.php` — Form validation, empty reasons, same-status guard, missing attendance
- `ApprovalWorkflowTest.php` — Atomic approvals, rejections, duplicate approval block, competing decisions
- `AuditLogTest.php` — Audit record creation and model-level immutability
- `SeederVerificationTest.php` — End-to-end verification of seeded demo data and portal routes

---

## Architecture & Security Design

### Service-Oriented Workflow (`app/Services/AttendanceCorrectionService.php`)
All state-changing attendance correction operations live in `AttendanceCorrectionService`:
- **Never trusts client-supplied `school_id`, `user_id`, or `role`:** Always derives tenant and actor from `$request->user()`.
- **Concurrency & Race Condition Protection:** `approveRequest()` and `rejectRequest()` wrap everything in `DB::transaction()`, lock the `correction_requests` row (`lockForUpdate()`), verify `status === Pending` and zero existing `decision_logs`, lock the `attendance` row (`lockForUpdate()`), update statuses, and insert the permanent `decision_logs` record.
- **Database Integrity:**
  - `attendance`: unique constraint on `(school_id, student_id, attendance_date)`.
  - `decision_logs`: unique constraint on `(correction_request_id)` guaranteeing at most one audit decision per request.
  - `DecisionLog` model throws `LogicException` on `updating` and `deleting` events to prevent tampering.

### Permission Layers
1. **Authentication Middleware (`auth`)** — Blocks unauthenticated users.
2. **Role Middleware (`role:teacher` / `role:principal`)** — Returns HTTP `403` for cross-role access.
3. **Policies (`AttendancePolicy`, `CorrectionRequestPolicy`)** — Enforces school ownership, class assignment, and principal authority.
4. **Scoped Queries (`scopeForSchool`)** — Every list, filter, lookup, and detail query explicitly filters by `school_id` (and assigned `class_id` for teachers).

---

## Database Schema Summary

- `schools` — Fictional institutions (`SPS`, `GVHS`)
- `users` — Teachers and principals scoped to `school_id` and `role`
- `classes` — Classes per school and academic year
- `class_teacher` — Pivot assigning teachers to specific classes within their school
- `students` — Student profiles with unique `(school_id, admission_number)`
- `attendance` — Daily attendance (`Present`, `Absent`, `Late`) with unique `(school_id, student_id, attendance_date)`
- `correction_requests` — Teacher correction proposals and principal decisions
- `decision_logs` — Permanent immutable audit trail with unique `correction_request_id`

---

## Known Limitations & Notes

- Automated tests in `phpunit.xml` default to SQLite `:memory:` for zero-config CI execution; for MySQL verification, run `php artisan migrate --seed` against MySQL 8.0 and test with `.env` configured.
- The application uses CDN-hosted Bootstrap 5.3, Bootstrap Icons, Google Fonts, and Chart.js 4.4 in Blade layouts for zero Node/Vite build dependency during evaluation.
