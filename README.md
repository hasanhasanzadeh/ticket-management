# Ticket Management System

Laravel 13 application for ticket intake, two-level approval, external delivery, notifications, and role-based dashboards.

## Features

- Sanctum authentication with `USER`, `ADMIN_LEVEL_1`, and `ADMIN_LEVEL_2` roles
- Ticket creation with private PDF/JPG/JPEG/PNG/WEBP attachments (max 5 MB)
- Two-level approval, rejection with reason, and bulk approval
- Outbox delivery to a simulated external service with hourly retry
- Database and email notifications
- Role-based dashboards
- Vue 3 interface with RTL support

## Requirements

- PHP 8.3+
- Composer 2
- Node.js 22
- SQLite for local use, or MySQL 8.4
- Docker and Docker Compose for the containerized environment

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

## Docker

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Open `http://localhost:8080`.

Stop containers without deleting volumes:

```bash
docker compose down
```

## Development accounts

These accounts are for local development only:

| Role | Email | Password |
| --- | --- | --- |
| Admin Level 1 | admin1@example.com | Admin@123456 |
| Admin Level 2 | admin2@example.com | Admin@123456 |
| User | test@example.com | password |

Public registration always creates a `USER`. Role values sent by clients are rejected.

## API

Base path: `/api/v1`

```json
{
  "success": true,
  "message": "Operation completed successfully.",
  "data": {},
  "errors": null
}
```

`GET /api/user` remains available for Sanctum compatibility.

## Tests

```bash
php artisan test
vendor/bin/pint --test
composer validate
```
