# Northfield College Enrollment System

A school enrollment system built with **PHP 8.4, CodeIgniter 4, MySQL 8, jQuery/AJAX and Bootstrap 5**.
The school, people and fees are made up.

| Enrollment builder (student view) | Printable registration form |
|---|---|
| ![Enrollment](docs/screenshots/enrollment.png) | ![Registration form](docs/screenshots/registration-form.png) |

More: [sign in](docs/screenshots/login.png) · [dashboard](docs/screenshots/dashboard.png) · [students](docs/screenshots/students.png) · [fees](docs/screenshots/fees.png)

## Features

- Student records and academic history (grades)
- Subjects with prerequisites; sections with schedules and capacity limits
- Enrollment with prerequisite, schedule-conflict, duplicate-subject, 24-unit and capacity checks
- Fee computation (assessment) with scholarship and payment-plan discounts
- Installment schedule
- Printable registration form
- Login with three roles

| | Admin | Registrar | Student |
|---|:-:|:-:|:-:|
| Own record, enroll, assess, print | ✓ | ✓ | own only |
| All students, grades, reopen / cancel enrollments | ✓ | ✓ | |
| View subjects and sections | ✓ | ✓ | |
| Edit subjects, sections, fees, users, scholarships | ✓ | | |

## Setup

Requirements: PHP 8.2+ (`intl`, `mbstring`, `mysqli`), Composer, MySQL 8 server binaries, `openssl`.
The scripts use `.tools/php/php` if it exists, otherwise the `php` on your PATH.
With a project-local Composer, run `bin/php .tools/composer/composer.phar install` instead of the first step.
MySQL is expected in `/usr/local/mysql` (override with `MYSQL_BASE`).

```bash
composer install
```

```bash
bin/setup.sh
```

```bash
bin/serve.sh
```

Open <http://localhost:8080>. Sign in as `admin`, `registrar`, `andrea` or `marco`.
`bin/setup.sh` generates random passwords into `.env` (git-ignored): see the `demo.password.*` lines
(`andrea` and `marco` share `demo.password.student`).

`bin/db.sh start|stop|status` controls a **private MySQL server** on `127.0.0.1:3307` with its data in
`.tools/mysql`. It never reads your `my.cnf` or touches other databases.
`bin/setup.sh --fresh` wipes and reseeds this project's database.

### Things to try

1. As `andrea`, start an enrollment. Each unavailable section says why.
2. As `registrar`, enroll Marco (student search → record → Enroll) into **CC104-B**, which has one seat.
   Switch plans to see fees and due dates change, assess, then print.
3. `bin/test.sh --filter Concurrency` races eight processes for one seat.

## Tests

The database must be running (`bin/db.sh start`). Tests use a separate `school_enrollment_test` database.

```bash
bin/test.sh
```

- `tests/unit` – fee computation, money parsing, installment rounding and due dates, prerequisite / conflict / unit rules
- `tests/database` – enrollment transactions, capacity, **multi-process concurrency**, maintenance guard rails
- `tests/feature` – login, roles, ownership, CSRF, screens

## Database design

```mermaid
erDiagram
    programs ||--o{ students : has
    students |o--o| users : "signs in as"
    students ||--o{ student_grades : earned
    students ||--o{ enrollments : makes
    terms ||--o{ enrollments : in
    terms ||--o{ sections : offers
    terms ||--o{ fee_items : prices
    subjects ||--o{ sections : "scheduled as"
    subjects ||--o{ subject_prerequisites : requires
    subjects ||--o{ student_grades : for
    enrollments ||--o{ enrollment_subjects : contains
    sections ||--o{ enrollment_subjects : "seat in"
    enrollments ||--o| assessments : "billed by"
    payment_plans ||--o{ assessments : under
    assessments ||--o{ assessment_lines : itemizes
    assessments ||--o{ installments : "due as"
```

Schema: [`app/Database/Migrations`](app/Database/Migrations). Constraints that matter:

| Constraint | Protects against |
|---|---|
| `CHECK (enrolled_count <= capacity)` on `sections` | over-booking, even from buggy code or manual SQL |
| `UNIQUE (student_id, term_id)` on `enrollments` | two enrollments from a double click |
| `UNIQUE (enrollment_id, subject_id)` | the same subject twice |
| `UNIQUE (enrollment_id)` on `assessments` | double billing |

## Key decisions

**The last seat.** Reading the count, checking it and then writing lets two requests both pass the check.
Instead the seat is taken in one statement inside a transaction:

```sql
UPDATE sections SET enrolled_count = enrolled_count + 1
 WHERE id = ? AND enrolled_count < capacity
```

InnoDB locks the row, so a second transaction waits and then re-evaluates the `WHERE` on the new value.
Zero affected rows means "full". The enrollment row is also locked (`SELECT ... FOR UPDATE`) so one student
cannot slip two conflicting subjects through parallel requests. Lock order is always enrollment, then section;
deadlocks are retried. See [`EnrollmentService`](app/Services/EnrollmentService.php).
The counter is denormalized on purpose: it gives one row to lock and compare.

**Layers.** Controllers handle HTTP, models handle validation and queries, `app/Services` owns transactions,
and `app/Libraries` holds pure rules (fees, installments, prerequisites) that are tested without a database.
The same rule method produces both the refusal and the "why not" text on screen.

**Money** is `DECIMAL` in MySQL and integer centavos in PHP. Installment remainders go one centavo each to the
earliest installments, so the schedule always adds up exactly.

**Assessments are snapshots.** Lines and installments are stored, so changing a fee later does not rewrite
what a student was already told. Finalizing also re-checks prerequisites in case a grade was corrected.

**Discounts** apply to tuition only; scholarship and plan discounts add up and are capped at 100% of tuition.

**Security.** `password_hash`, session ID regenerated at login, login throttling, CSRF on every POST (including
AJAX), output escaping, query bindings, role filters on routes plus ownership checks (another student's id
returns 404). Deactivating an account takes effect on the next request.

## Limitations

- One active term, set by the seeder; there are no term, program or payment-plan screens.
- No payment collection: the installment schedule is a plan, not a ledger.
- Draft enrollments hold their seats until removed or cancelled; there is no expiry.
- No audit log, password self-service or subject/section deletion.
- Prerequisite loops are checked on save, but two admins editing at the same moment are not locked against each other.
- `bin/serve.sh` uses PHP's development server. It is not a production deployment.

## Third-party code

CodeIgniter 4 and its app starter (MIT, [LICENSE-codeigniter.txt](LICENSE-codeigniter.txt)); jQuery 3.7.1 and
Bootstrap 5.3.3 (MIT), vendored in `public/assets` so the app runs offline.
