# Approval Service (Laravel)

This project implements a lightweight approval workflow service for content review in Laravel. It supports creating approval requests, listing and fetching them by workspace, and resolving them with approve/reject/cancel actions.

## Features
- Workspace-scoped approval requests
- Idempotent creation for duplicate client requests
- Final-state protection for approve/reject/cancel transitions
- Audit trail via approval request events
- Sanitized payloads for events and logs
- Health and readiness endpoints

## Auth stub
The service uses simple headers for local development:
- X-Workspace-Id
- X-User-Id
- X-User-Actions

Example:
```http
X-Workspace-Id: ws_1
X-User-Id: usr_1
X-User-Actions: approval:create,approval:read
```

## Local run (Laragon / local PHP)
```bash
cd c:\laragon\www\testi
copy .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan serve
```

Then call the API, for example:
```bash
curl -X POST http://127.0.0.1:8000/api/v1/workspaces/ws_1/approval-requests \
  -H "X-Workspace-Id: ws_1" \
  -H "X-User-Id: usr_1" \
  -H "X-User-Actions: approval:create,approval:read" \
  -H "Content-Type: application/json" \
  -d '{"sourceType":"publication","sourceId":"pub_123","title":"Instagram reel draft","description":"Needs final approval","reviewerUserIds":["usr_1","usr_2"]}'
```

## Tests
```bash
php artisan test --filter=ApprovalRequestApiTest
```

## Docker
```bash
docker compose up --build
```

The service will be available at http://localhost:8000.
