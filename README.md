# ZETA

Internal PM/operator workflow API that ingests incoming emails, produces AI-assisted structured task drafts, and requires explicit human approval before any final task would be created.

## Architecture overview

The application follows a layered, interface-driven design:

```
HTTP (Controllers + Form Requests + API Resources)
        ↓
Application Services (orchestration, transactions, workflow rules)
        ↓
Contracts / DTOs (AI abstraction, transport objects)
        ↓
Eloquent Models + Migrations
```

**Controllers** validate input via Form Requests, delegate to services, and return API Resources. They contain no business rules.

**Services** own workflow orchestration:

- `IncomingEmailIngestionService` — duplicate detection, persistence, AI evaluation, draft creation, audit logging
- `TaskDraftApprovalService` — approve / reject / override with state guards
- `TaskDraftQueryService` — read model for draft detail + related audit trail
- `AuditLogService` — centralized audit persistence

**Contracts** decouple AI from the rest of the stack. Controllers and ingestion logic depend on `TaskDraftGeneratorInterface`, not a concrete provider.

**Domain exceptions** map business failures to structured JSON responses and correct HTTP status codes.

## API overview

Base path: `/api`

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/incoming-emails` | Ingest email, run AI evaluation, create pending task draft |
| `GET` | `/task-drafts/{id}` | Fetch draft with original email, AI evaluation, decisions, audit logs |
| `POST` | `/task-drafts/{id}/approve` | Approve draft (from `pending` or `overridden`) |
| `POST` | `/task-drafts/{id}/reject` | Reject draft with optional reason |
| `POST` | `/task-drafts/{id}/override` | Operator overrides AI fields before approval |

### Example: ingest email

```http
POST /api/incoming-emails
Content-Type: application/json

{
  "from": "pm@company.com",
  "subject": "Critical bug in checkout",
  "body": "Users cannot complete checkout when a coupon is applied. Please investigate urgently.",
  "external_message_id": "msg-12345"
}
```

**201 Created** — returns a `TaskDraftResource` with `status: pending`. No final task is created automatically.

### Example: override then approve

```http
POST /api/task-drafts/1/override
{
  "reason": "Priority corrected after customer call",
  "fields": {
    "priority": "high",
    "title": "[BUG] Checkout coupon failure"
  }
}

POST /api/task-drafts/1/approve
```

## Setup instructions

### Requirements

- PHP 8.3+
- Composer
- SQLite (default for local/testing) or MySQL/PostgreSQL

### Install and run

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

### Run tests

```bash
php artisan test
```

### Configuration

AI implementation is bound in `App\Providers\AppServiceProvider`:

```php
$this->app->bind(TaskDraftGeneratorInterface::class, MockAiTaskDraftGenerator::class);
```

Swap `MockAiTaskDraftGenerator` for an OpenAI/Claude adapter without changing controllers or ingestion services.

## Database schema explanation

### `incoming_emails`

Stores the raw inbound message. `hash` (SHA-256 of normalized from/subject/body) enforces idempotency. Optional `external_message_id` supports provider-level deduplication.

### `ai_evaluations`

One or more evaluations per email (current flow writes one per ingestion attempt). Holds provider metadata, parsed structured output, confidence, and failure details.

### `task_drafts`

Human-reviewable suggestion derived from AI output. Status lifecycle: `pending` → (`overridden`) → `approved` | `rejected`. This table does **not** represent a finalized production task.

### `approval_decisions`

Immutable record of operator actions (`approved`, `rejected`, `overridden`) including notes and overridden field snapshots.

### `audit_logs`

Cross-entity audit trail keyed by `entity_type` + `entity_id` for ingestion, AI, and approval events.

## AI abstraction design

```php
interface TaskDraftGeneratorInterface
{
    public function generateFromEmail(IncomingEmailData $email): TaskDraftData;
}
```

`MockAiTaskDraftGenerator` simulates provider behavior using keyword/heuristic rules:

- Detects type (`bug`, `feature`, `question`, `task`)
- Assigns priority from urgency language
- Computes confidence score
- Surfaces `missing_information` and `suggested_next_action`

Test hooks:

- Subject containing `[ai-fail]` triggers `AiProviderException`
- Short, non-actionable content triggers `EmailTooVagueException`

A real provider adapter would:

1. Implement the same interface
2. Map provider JSON into `TaskDraftData`
3. Optionally expose `providerName()` via a small contract or wrapper if you want to avoid `instanceof` checks in ingestion

## Approval workflow

1. Email ingested → draft created in `pending`
2. Operator reviews via `GET /task-drafts/{id}`
3. Operator may:
   - **Approve** — allowed from `pending` or `overridden`
   - **Reject** — blocked if already `approved`
   - **Override** — updates draft fields, sets `overridden`, requires `reason` + at least one field
4. Approving sets `approved_at` and records an `approval_decisions` row
5. All actions append `audit_logs`

**Important:** approving a draft does not create a downstream “final task” record in this codebase; that would be a separate bounded context integrated post-approval.

## Validation and failure handling

| Scenario | HTTP | `error` code |
|----------|------|----------------|
| Duplicate email (hash or external ID) | 409 | `duplicate_email` |
| AI provider failure | 502 | `ai_provider_failure` |
| Missing mandatory AI output | 422 | `missing_ai_fields` |
| Email too vague for AI | 422 | `email_too_vague` |
| Approve twice / invalid transition | 409 | `invalid_approval_state` |
| Override without reason / fields | 422 | Laravel validation errors |

Request validation highlights:

- `from` must be a valid email
- `subject` required
- `body` minimum 30 characters
- Override requires `reason` and at least one valid entry in `fields`

## Assumptions

- Single-tenant internal API (no authentication layer in this iteration)
- One task draft per incoming email
- Operators are trusted; no per-operator identity tracking yet
- SQLite is sufficient for local development and automated tests
- Final task creation lives outside this service and would subscribe to approval events in a future iteration

## Trade-offs / simplifications

- **Mock AI only** — fast to demo and test; production would add retries, rate limits, and async processing
- **Synchronous ingestion** — email → AI → draft in one HTTP request; high volume should move to a queue
- **Provider name detection** uses `instanceof MockAiTaskDraftGenerator` in ingestion for audit metadata; a dedicated `AiProviderMetadata` value object would remove that coupling
- **No authentication/authorization** — reduces scope; should be added before production exposure
- **Audit log querying** aggregates related entities in application code rather than materialized views

## Future improvements

- Queue-based ingestion (`ProcessIncomingEmail` job) with idempotency keys
- Real LLM adapter with prompt versioning and token/cost logging
- Operator authentication + attribution on `approval_decisions`
- Domain events (`TaskDraftApproved`) to create final tasks in a separate service
- Webhook ingestion from SES/Postmark/Graph API
- Admin UI for operator review
- Soft deletes and retention policies for email bodies (PII/compliance)
- OpenAPI specification and contract tests

## Project structure

```
app/
  Contracts/TaskDraftGeneratorInterface.php
  Data/IncomingEmailData.php, TaskDraftData.php
  Enums/
  Exceptions/
  Http/
    Controllers/Api/
    Requests/
    Resources/
  Models/
  Services/
    Ai/MockAiTaskDraftGenerator.php
    IncomingEmailIngestionService.php
    TaskDraftApprovalService.php
    TaskDraftQueryService.php
    AuditLogService.php
database/migrations/
routes/api.php
tests/Feature/
```

## License

MIT
