# Lens & Light — Online Photography Booking System

A responsive PHP/MySQL application for managing photographers, client bookings, gallery photo links, and user accounts. The project uses a small MVC-style structure, PDO prepared statements, server-rendered pages, and a Fetch/JSON photographer search.

## Requirements

- XAMPP (Apache, PHP 8.1+ and MySQL/MariaDB)
- PHP extensions `pdo` and `pdo_mysql`
- A modern browser with JavaScript enabled for the enhanced photographer search

The normal HTML pages and forms still work without JavaScript. Gallery entries store an HTTP(S) photo URL; the application does not upload image files.

## Setup

1. Copy the project directory into `C:\xampp\htdocs\ben`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. In phpMyAdmin, import `database/schema.sql`, then import `database/seed.sql`. The schema creates and selects the `photography_booking` database.
4. If your local MySQL credentials differ from the defaults, configure the database environment variables before starting Apache:

   | Variable | Default |
   | --- | --- |
   | `DB_HOST` | `127.0.0.1` |
   | `DB_NAME` | `photography_booking` |
   | `DB_USER` | `root` |
   | `DB_PASS` | empty string |

   These defaults are for a local XAMPP installation only. Use a dedicated least-privilege database account and a strong password outside development.
5. Open <http://localhost/ben/public/>.
6. Sign in with the seeded administrator account:

   - Username: `admin`
   - Password: `PhotoAdmin2026!`

   Change or remove the demo account after setup. Registering through the sign-up page always creates a `client` account; only administrators can create or change administrator accounts.

For an existing installation, run `database/migrate_booking_ownership.sql` once in phpMyAdmin before using the updated booking permissions. Existing bookings remain unassigned and are visible only to administrators until an administrator edits them and assigns an owner.

No Composer or npm dependencies are required.

## Database design

`database/schema.sql` defines four tables:

- `users`: unique username and email, password hash, role, and creation time.
- `photographers`: contact information, specialty, and hourly rate.
- `bookings`: client details, owning user FK, photographer FK, event date, duration, amount, and status. Unassigned legacy bookings are administrator-only.
- `galleries`: one photo URL per row and one booking FK.

The schema uses integer primary keys and foreign keys. Referenced photographers or bookings use `ON DELETE RESTRICT`; when an account is deleted, its bookings become unassigned with `ON DELETE SET NULL` and remain administrator-only. Single-valued columns and entity-specific facts are stored once; booking and gallery rows refer to their related entities by key. The design has no repeating groups or transitive descriptive dependencies and is in 3NF. `database/seed.sql` inserts the demo administrator and sample records.

## Routes

All pages are routed through `public/index.php` using the `route` query parameter.

| Route | Methods | Access | Purpose |
| --- | --- | --- | --- |
| `?route=login` | GET, POST | Public | Sign in |
| `?route=register` | GET, POST | Public | Create a client account |
| `?route=logout` | POST | Signed in | Sign out |
| `?route=dashboard` | GET | Signed in | Summary and latest bookings |
| `?route=account` | GET, POST | Signed in | View and update your own username, email, and password |
| `?route=photographers` | GET | Signed in | View photographers; only administrators can add, edit, or delete photographer records |
| `?route=bookings` | GET | Signed in | Manage your own bookings; administrators can manage all users' bookings |
| `?route=galleries` | GET | Signed in | Clients can view their own galleries; photographers can manage galleries for their own bookings; administrators can manage all galleries |
| `?route=users` | GET | Administrator | User CRUD |
| `?route=api.photographers&search=...` | GET | Signed in | Search photographers; JSON `{ "data": [...], "meta": { "count": n } }` |

Create, edit, and delete use `action=create`, `action=edit&id=...`, and POST actions `store`, `update&id=...`, and `delete&id=...` on the corresponding entity route. Deletes of referenced records are rejected by the database and shown as a safe user-facing message.

## Source layout

- `public/index.php` — front controller and route/method checks.
- `public/assets/` — responsive CSS and browser JavaScript.
- `src/Controllers/` — authentication, dashboard, CRUD, and API request coordination.
- `src/Models/` — PDO access for catalog entities and users.
- `src/Services/` — entity metadata and server-side validation.
- `src/Support/` — database connection and shared session, CSRF, escaping, and rendering helpers.
- `src/Views/` — escaped HTML templates.
- `config/config.php` — environment-based database configuration.
- `database/` — schema and sample data.

## Security and validation

- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- Session IDs are regenerated after sign-in. Session cookies use `HttpOnly`, `SameSite=Lax`, and `Secure` when HTTPS is active.
- Every POST, including sign-in, sign-up, logout, and CRUD actions, checks a session CSRF token with `hash_equals()`.
- Booking ownership and client name are set from the authenticated account for non-admin users; their phone number remains manually entered. New non-admin bookings are always `pending`, and only administrators can change booking status or assign an owner.
- Gallery access follows booking ownership: clients have read-only access to galleries for their own bookings, photographers can add, view, edit, and delete galleries for their own bookings, and administrators can manage all galleries.
- Account settings are limited to the signed-in user's own login information; the account role cannot be changed there.
- Server-side validation enforces required fields, lengths, ranges, allowed values, dates, email, phone formats, unique usernames/emails, and existing foreign-key targets. Browser validation is convenience only.
- SQL values use PDO prepared statements. Dynamic table/column names come only from the fixed entity catalog.
- HTML output is escaped with `htmlspecialchars()`. Search results are inserted into the DOM with `textContent` and DOM methods rather than HTML strings.
- Unexpected errors are written to the PHP error log; browser responses do not include SQL details or stack traces.

## Test evidence

Run PHP syntax checks from PowerShell in the project directory:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```

Manual cases and expected outcomes are in [`TEST_PLAN.md`](TEST_PLAN.md). Record the actual result and evidence (browser response, database row count, or screenshot) in its Result column during a local run. A successful PHP lint confirms syntax only; it does not replace the database-backed and browser tests.

### Evidence status

| Check | Expected evidence | Result |
| --- | --- | --- |
| PHP syntax check | `No syntax errors detected` for each PHP file | Passed for all PHP files with PHP 8.2.12 |
| CRUD and JSON smoke test | Create, list, update, and delete records in each entity; search JSON result | Passed against local MySQL using the PHP development server |
| Browser Fetch interaction | Search updates the photographer table and result count without navigation | Passed in the integrated browser |
| Responsive layout | Mobile viewport has no horizontal page overflow; navigation menu opens | Passed at 390px viewport width |
| CSRF and API authentication | Invalid CSRF rejected; unauthenticated API returns 401 | Passed |
| Validator smoke test | Valid photographer accepted; invalid booking fields rejected | Passed |
| Schema and seed import | Four tables and seeded admin/sample rows visible in phpMyAdmin | Verify for a fresh local install |
| Remaining browser and deployment plan | Results recorded in `TEST_PLAN.md` | Complete remaining cases in `TEST_PLAN.md`; Node.js is not installed for a separate JS syntax check |
