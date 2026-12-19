# Customs

A Laravel REST API for managing customs clearance workflows: importers register shipments and release requests, customs officers and admins review them through a shared status workflow, and every step is tracked with tasks, notifications, audit logs, and real-time chat.

## Highlights

- **Three roles, one API** — `admin`, `officer`, and `importer` accounts, enforced by dedicated role middleware on top of Sanctum token authentication.
- **Shipment & release-request review workflow** — both resources move through `pending → review → accepted / refused / request_updated`, with separate review endpoints for officers and admins, and a guard that a release request can only be accepted when its shipment is accepted.
- **Document uploads** — shipment invoice and packing list, release-request document, and chat attachments, stored on the public disk with replacement cleanup on update.
- **Polymorphic task assignment** — admins assign tasks to officers against either a shipment or a release request (`taskable` morph relation, unique per assignee + target); task status auto-syncs when the related record is accepted (`completed`) or refused (`cancelled`).
- **Database notifications** — 20 queued notification classes covering review starts, acceptances, refusals, update requests, task assignment/updates, and support-ticket changes, with unread count / mark-as-read endpoints.
- **Real-time chat** — private/group conversations with attachments and read receipts; new messages are broadcast over a private Pusher channel (`chat.{conversationId}`, event `message.sent`).
- **Role dashboards with exports** — search, filtering, and status statistics for shipments, releases, and tasks, plus CSV and inline PDF exports (DomPDF) for importer, officer, and admin dashboards.
- **Audit trail** — create/update/delete/status-change actions are written to an `audit_logs` table (actor, target, JSON changes) and exposed to admins with search.
- **Support tickets & pickup appointments** — importers open tickets optionally linked to a shipment number; accepted release requests surface as pickup appointments by `pickup_date`.

## Workflow

1. An **importer** registers and logs in, then creates a **shipment** (company, unique shipment number, port, USD value, invoice + packing-list uploads).
2. The importer files a **release request** against the shipment with a supporting document.
3. An **admin** assigns the shipment/release to an **officer** as a task.
4. The **officer** (or admin) reviews it: start review, accept, refuse, or request updates — the importer is notified at each step and can update and resubmit.
5. On acceptance, a `pickup_date` is set and the importer sees it under pickup appointments; related tasks are auto-completed.
6. Throughout, users can chat in real time, open support tickets, and admins can inspect the audit log and export dashboard reports.

## Modules

| Module | Responsibility |
| --- | --- |
| Auth & Profile | Importer self-registration, username/password login issuing Sanctum tokens, logout, profile show/update/delete |
| Users (admin/officer) | Admin CRUD for officers; admin/officer CRUD for importers |
| Shipments | CRUD with document uploads, status workflow, officer/admin review |
| Release Requests | CRUD linked to shipments, review workflow, approve/reject shortcuts, pickup appointments |
| Tasks | Admin assignment to officers (polymorphic target), my-tasks / created-tasks views, status auto-sync |
| Dashboards | Per-role search, filters, stats, CSV/PDF export |
| Notifications | Database notifications, unread listing/count, mark read / read-all |
| Chat | Conversations, messages with attachments, read marking, Pusher broadcasting, admin conversation oversight |
| Support Tickets | Importer ticket CRUD; admin status management |
| Audit Logs | Admin-only listing, search, show, delete |
| Ports | Reference data for shipment ports (seeded) |

## Architecture

A conventional Laravel API structure with role-segmented controllers:

```
app/
├── Events/            # MessageSentEvent (ShouldBroadcast, private channel)
├── Http/
│   ├── Controllers/Api/
│   │   ├── Admin/     # dashboards, reviews, tasks, support, release requests
│   │   ├── Importer/  # auth, shipments, dashboard, pickup, support
│   │   └── officer/   # officer CRUD, dashboards, reviews
│   └── Middleware/    # admin / officer / importer / admin-officer / admin-importer role gates
├── Models/            # User, Shipment, ReleaseRequest, Task, Port,
│                      # SupportTicket, Conversation, Message, AuditLog
├── Notifications/     # 20 queued database notifications
└── Traits/            # HasTasks (morph tasks + status sync),
                       # ChecksTaskAssignment, LogsActivity (audit trail)
routes/
├── api.php            # all API endpoints, grouped by role middleware
└── channels.php       # private chat channel authorization
database/
├── migrations/        # schema incl. status enums, morphs, jobs, notifications
└── seeders/           # AdminSeeder, PortSeeder
```

Key design points:

- **Authorization** is role-based via the `users.type` enum (`importer`, `officer`, `admin`) checked in middleware; ownership scoping (e.g. an importer only sees their own shipments, tickets, and appointments) is applied in controllers.
- **Validation** is performed inline in controllers (`$request->validate(...)`), including file-type/size rules for uploads and `in:` rules for review actions.
- **Cross-cutting behavior** lives in traits: `HasTasks` keeps task status in sync with shipment/release status and notifies assignees; `LogsActivity` writes audit entries.
- **Notifications** implement `ShouldQueue` and use the `database` channel, so a queue worker can process them asynchronously.
- **Broadcasting** uses Laravel's broadcasting with Pusher; channel access is restricted to conversation participants.

## Tech Stack

| Layer | Technology |
| --- | --- |
| Language | PHP `^8.1` |
| Framework | Laravel `^10.10` |
| Auth | Laravel Sanctum `^3.3` (personal access tokens) |
| Database | MySQL (default connection; status enums use MySQL `ALTER TABLE ... ENUM`) |
| Broadcasting | Pusher (`pusher/pusher-php-server ^7.2`, default broadcast driver) |
| PDF export | barryvdh/laravel-dompdf `^3.1` |
| HTTP client | Guzzle `^7.2` |
| Dev tools | PHPUnit `^10.1`, Laravel Pint `^1.0`, Sail `^1.18`, Faker, Mockery |
| Frontend tooling | Vite `^5.0`, laravel-vite-plugin `^1.0`, Axios `^1.6.4` (default welcome page only; the product is the API) |

## Getting Started

### Prerequisites

- PHP 8.1+ with Composer
- MySQL 8 (or compatible)
- A Pusher account (only needed for real-time chat broadcasting)

### Installation

```bash
git clone https://github.com/Fekryelsherif/Customs.git
cd Customs
composer install
cp .env.example .env
php artisan key:generate
```

Configure the database (and Pusher, see below) in `.env`, then:

```bash
php artisan migrate --seed   # creates schema, seeds the admin account and ports
php artisan storage:link     # expose uploaded documents/attachments
php artisan serve
```

The API is served under `http://localhost:8000/api`.

> The seeder creates an initial admin account — review `database/seeders/AdminSeeder.php` and change its credentials before any real deployment.

### Environment & Services

| Variable | Purpose |
| --- | --- |
| `DB_CONNECTION` / `DB_HOST` / `DB_PORT` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | MySQL connection (default driver: `mysql`) |
| `BROADCAST_DRIVER` | Defaults to `pusher` in config; set to `log` or `null` if you don't need real-time chat |
| `PUSHER_APP_ID` / `PUSHER_APP_KEY` / `PUSHER_APP_SECRET` / `PUSHER_APP_CLUSTER` | Pusher credentials for chat broadcasting (plus the `VITE_PUSHER_*` mirrors for a frontend client) |
| `QUEUE_CONNECTION` | Defaults to `sync`; set to `database` (a `jobs` table migration is included) and run `php artisan queue:work` to process queued notifications asynchronously |
| `FILESYSTEM_DISK` | Uploads use the `public` disk explicitly; run `storage:link` so files are web-accessible |
| `CACHE_DRIVER` / `SESSION_DRIVER` | Default `file` drivers are sufficient for local use |

Mail, Redis, and AWS variables exist in `.env.example` (Laravel defaults) but are not required by the current code — notifications use the database channel only.

## Authentication

- Importers self-register; officer and admin accounts are created by an admin (the first admin comes from the seeder).
- Login is by `user_name` + password and returns a Sanctum personal access token.
- Send the token as `Authorization: Bearer <token>` on protected endpoints.
- Logout revokes all of the user's tokens.
- Role middleware (`admin`, `officer`, `admin-officer`, `admin-importer`) returns `403` for users of the wrong type.

```http
POST /api/importer/register
POST /api/importer/login
POST /api/importer/logout        (auth)
GET  /api/user                   (auth)
GET  /api/profile                (auth)
PUT  /api/profile                (auth)
DELETE /api/profile              (auth)
```

## Main Endpoints

All routes are prefixed with `/api`. `(auth)` = Sanctum token required; role tags show the additional middleware gate.

### Users

```http
GET    /admin/officers           (auth, admin)
POST   /admin/officers           (auth, admin)
GET    /admin/officers/{id}      (auth, admin)
PUT    /admin/officers/{id}      (auth, admin)
DELETE /admin/officers/{id}      (auth, admin)

GET    /admoffic/importers       (auth, admin-officer)
POST   /admoffic/importers       (auth, admin-officer)
GET    /admoffic/importers/{id}  (auth, admin-officer)
PUT    /admoffic/importers/{id}  (auth, admin-officer)
DELETE /admoffic/importers/{id}  (auth, admin-officer)
```

### Shipments & Release Requests

```http
GET    /shipments                            (auth, admin-importer)
POST   /shipments                            (auth, admin-importer)  # multipart: invoice, packing_list
GET    /shipments/{id}                       (auth, admin-importer)
PUT    /shipments/{id}                       (auth, admin-importer)
DELETE /shipments/{id}                       (auth, admin-importer)
PATCH  /officer/shipments/{id}/review        (auth, officer)
PATCH  /admin/shipments/{id}/review          (auth)

GET    /release-requests                     (auth)
POST   /release-requests                     (auth)  # multipart: document
GET    /release-requests/{id}                (auth)
PUT    /release-requests/{id}                (auth)
DELETE /release-requests/{id}                (auth)
PATCH  /release-requests/{id}/approve        (auth)
PATCH  /release-requests/{id}/reject         (auth)
PATCH  /officer/release_requests/{id}/review (auth, officer)
PATCH  /admin/release-requests/{id}/review   (auth)

GET    /importer/appointments                (auth)  # pickup appointments
GET    /importer/appointments/{id}           (auth)
DELETE /importer/appointments/{id}           (auth)
```

Review endpoints accept an `action` field (`start`, `accepted`, `refused`, `request_updated`, and `follow_updated` on the admin side) and notify the importer of each transition.

### Tasks

```http
POST   /tasks            (auth, admin)  # assign to an officer, target = shipment or release request
GET    /tasks            (auth, admin)
GET    /tasks/{id}       (auth, admin)
PUT    /tasks/{id}       (auth, admin)
DELETE /tasks/{id}       (auth, admin)
GET    /mytasks          (auth)         # tasks assigned to me
GET    /tasks/created    (auth)         # tasks I created
```

### Dashboards (search / filter / stats / export)

Each role has a dashboard group with the same pattern — e.g. for importers:

```http
GET /importer/dashboard/shipments/search     (auth)
GET /importer/dashboard/shipments/filter     (auth)
GET /importer/dashboard/shipments/stats      (auth)
GET /importer/dashboard/shipments/export/csv (auth)
GET /importer/dashboard/shipments/export/pdf (auth)
# …same pattern for /releases/…
```

Officers get the equivalent under `/officer/shipments/…`, `/officer/releases/…`, and `/officer/tasks/…` (auth, officer); admins under `/admin/shipments/…`, `/admin/releases/…`, and `/admin/tasks/…` (auth, admin).

### Notifications, Chat, Support, Audit

```http
GET /notifications                 (auth)
GET /notifications/unread          (auth)
GET /notifications/count           (auth)
GET /notifications/{id}            (auth)
PUT /notifications/{id}/read       (auth)
PUT /notifications/read-all        (auth)

GET  /officers                     (auth, admin-importer)  # officers available to chat with
POST /conversations                (auth)
GET  /conversations                (auth)
GET  /conversations/{id}           (auth)
POST /conversations/{id}/messages  (auth)  # optional attachment upload
POST /conversations/{id}/mark-read (auth)
GET  /admin/conversations          (auth, admin)
GET  /admin/conversations/{id}     (auth, admin)

POST   /importer/support/tickets          (auth)
GET    /importer/support/tickets          (auth)
GET    /importer/support/tickets/{id}     (auth)
PUT    /importer/support/tickets/{id}     (auth)
DELETE /importer/support/tickets/{id}     (auth)
GET    /admin/support/tickets             (auth, admin)
PATCH  /admin/support/tickets/{id}/status (auth, admin)
GET    /admin/support/tickets/{id}        (auth, admin)
DELETE /admin/support/tickets/{id}        (auth, admin)

GET    /audit/display   (auth, admin)
GET    /audit/search    (auth, admin)
GET    /audit/show/{id} (auth, admin)
DELETE /audit/destroy/{id} (auth, admin)
```

## Roadmap

- Add feature tests for the review workflow, role middleware, and task auto-sync (the suite currently contains only Laravel's default example tests).
- Extract validation into Form Requests and authorization into Policies; introduce API Resources for consistent response shapes.
- Move seeded admin credentials to environment variables.
- Add mail/broadcast channels to notifications in addition to the database channel.
- Publish an OpenAPI (Swagger) specification for the endpoints.
- Normalize route naming (`release_requests` vs `release-requests`) and controller namespaces.

## Author

**Ahmed Fekry** — Backend Developer (PHP / Laravel)

- GitHub: [github.com/Fekryelsherif](https://github.com/Fekryelsherif)
- LinkedIn: [linkedin.com/in/ahmed-fekry-7b862a217](https://www.linkedin.com/in/ahmed-fekry-7b862a217)
