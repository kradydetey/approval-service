# Approval Service Design

## Data model
- ApprovalRequest stores the workspace-scoped approval request, its source reference, reviewers, and final decision.
- ApprovalRequestEvent records every state transition and actor, which makes the audit trail explicit for later integration.

## Service boundaries
- The service only accepts external IDs for source objects and reviewer users.
- It does not implement neighboring services such as publication or user lookup.
- Authorization is handled with lightweight headers: X-Workspace-Id, X-User-Id, and X-User-Actions.

## Idempotency and state protection
- Create requests use an idempotency key derived from workspace, actor, and request payload.
- Repeated create requests return the existing record instead of creating duplicates.
- Final states (approved, rejected, canceled) reject any subsequent decision attempts with HTTP 409.

## Events and integration
- Each mutation emits an ApprovalRequestStateChanged event and persists an event record with actor and payload context.
- Payloads are sanitized before they are stored, logged, or emitted so secrets and provider URLs do not leak.

## Known compromises
- Auth is intentionally stubbed for local development and based on headers.
- The service uses SQLite by default for local development, while PostgreSQL can be used by switching the DB connection.
