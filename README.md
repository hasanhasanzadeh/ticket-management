# Ticket Management System

Laravel 13 application for ticket intake, two-level approval, external delivery, notifications, and role-based dashboards.

## Features

- User registration and Sanctum login. Public registration always creates a `USER`.
- Seeded `ADMIN_LEVEL_1` and `ADMIN_LEVEL_2` accounts. Admins cannot self-register.
- Ticket creation with a required PDF or image attachment (max 5 MB).
- Two-level approval, rejection with a reason, and transactional bulk approval.
- Ticket list and details loaded by Vue 3 from the Laravel API.
- Simulated external web service that can return `200` or `500`.
- Failed deliveries are logged, retried every hour, and can be retried immediately by Level 2.
- Database and email notifications for ticket owners after create, approval, rejection, and delivery. Level 1 admins are notified when a ticket is created. Level 2 admins are notified when a ticket is waiting for their review or when delivery fails.
- Role-based dashboards.

## Architecture

The application is a modular monolith under `app/Modules`:

- `User`: authentication and roles
- `Ticket`: intake, listing, details, and private attachments
- `Approval`: two-level workflow, rejection, bulk approval, and status history
- `ExternalService`: adapter to the fake HTTP service, outbox, retry, and delivery logs
- `Notification`: queued database and mail notifications
- `Dashboard`: role-specific statistics

HTTP controllers stay thin. Form requests validate input, policies authorize actions, and workflow rules live in `TicketStatus` and `TicketWorkflowService`. External delivery uses an outbox record, a stable idempotency key, row locking, and a queued job. Failed HTTP calls are stored on the outbox instead of Laravel `failed_jobs`. Unexpected queue crashes can still be inspected with `php artisan queue:failed`.

Ticket statuses:

- `PENDING_LEVEL_1`
- `PENDING_LEVEL_2`
- `PENDING_WEB_SERVICE`
- `WEB_SERVICE_FAILED`
- `COMPLETED`
- `REJECTED`

## Design assumptions

- Level 1 reviews new tickets. Level 2 reviews tickets already approved by Level 1.
- After Level 2 approval, the ticket is sent to the external service.
- The fake endpoint is for local and demo use. Set `EXTERNAL_SERVICE_FAKE_MODE` to `random`, `success`, or `http_500`.
- A failed delivery is retried automatically after one hour until it succeeds.
- Level 2 can also retry one or more failed deliveries immediately.
- Attachments are stored on the private local disk and downloaded through an authorized API route.

## Requirements

- PHP 8.3+
- Composer 2
- Node.js 22
- SQLite for local use, or MySQL 8.4
- Docker and Docker Compose for containerized environments

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Queue and scheduler:

```bash
php artisan queue:work --tries=1
php artisan schedule:work
```

## Docker development

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Open `http://localhost:8080`.

`docker compose up -d --build` also starts the queue worker and scheduler. Do not run `php artisan queue:work` or `php artisan schedule:work` on the host while these containers are running.

- `queue` runs `php artisan queue:work --sleep=1 --tries=1 --timeout=60`
- `scheduler` runs `php artisan schedule:work`

The scheduler runs `tickets:dispatch-due-deliveries` every minute. That command queues failed deliveries that are due. The queue worker then processes those jobs and queued notifications. After PHP notification changes, restart the worker with `docker compose restart queue`.

With `MAIL_MAILER=log`, email notifications are written to `storage/logs/laravel.log`. Open **Notifications** in the UI to see database notifications. Ticket owners and the reviewing admins each receive their own notifications.

Check status and logs:

```bash
docker compose ps
docker compose logs -f queue
docker compose logs -f scheduler
```

Restart only those services:

```bash
docker compose restart queue scheduler
```

Run a job or the scheduled command once:

```bash
docker compose exec app php artisan queue:work --once
docker compose exec app php artisan tickets:dispatch-due-deliveries
docker compose exec app php artisan schedule:list
```

## Docker production

```bash
cp .env.example .env
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec app php artisan migrate --seed
```

Open `http://localhost:8081`. Production Compose also starts `queue` and `scheduler`. Production Compose expects `APP_KEY` in `.env`. Disable the fake endpoint and point `EXTERNAL_SERVICE_URL` at the real service before a live deployment.

```bash
docker compose -f docker-compose.prod.yml logs -f queue
docker compose -f docker-compose.prod.yml logs -f scheduler
```

Stop containers without deleting volumes:

```bash
docker compose down
docker compose -f docker-compose.prod.yml down
```

Development and production Compose projects use separate names, so they can run independently.

## Development accounts

These accounts are for local development only:

| Role | Email | Password |
| --- | --- | --- |
| Admin Level 1 | admin1@example.com | Admin@123456 |
| Admin Level 2 | admin2@example.com | Admin@123456 |
| User | test@example.com | password |

`php artisan migrate --seed` also creates sample tickets for the test user.

## API

Base path: `/api/v1`

| Method | Path | Access |
| --- | --- | --- |
| POST | `/register` | Public |
| POST | `/login` | Public |
| POST | `/logout` | Authenticated |
| GET | `/profile` | Authenticated |
| GET | `/tickets` | Authenticated |
| POST | `/tickets` | User |
| GET | `/tickets/{ticket}` | Owner or authorized admin |
| GET | `/tickets/{ticket}/history` | Owner or authorized admin |
| GET | `/tickets/{ticket}/attachment` | Owner or authorized admin |
| POST | `/tickets/{ticket}/approve` | Level 1 or Level 2, by status |
| POST | `/tickets/{ticket}/reject` | Level 1 or Level 2, by status |
| POST | `/tickets/bulk-approve` | Admin |
| GET | `/tickets/{ticket}/external-logs` | Admin |
| GET | `/external-deliveries/failed` | Level 2 |
| POST | `/tickets/{ticket}/retry-delivery` | Level 2 |
| POST | `/external-deliveries/retry` | Level 2 |
| GET | `/notifications` | Authenticated |
| GET | `/dashboard/statistics` | Authenticated |

Successful responses use this envelope:

```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": {},
  "errors": null
}
```

`GET /api/user` remains available for Sanctum compatibility.

The fake external endpoint is `POST /api/internal/fake-external-tickets`.

## Tests

```bash
php artisan test
vendor/bin/pint --test
composer validate
```
