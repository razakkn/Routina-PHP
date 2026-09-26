# Routina AI module guide

All module APIs are versioned under `/api/v1`. Requests must use a Routina bearer token with the required scope. AI tools, Alexa, Google Home, Home Assistant, web, and mobile clients must call these APIs instead of accessing storage directly.

## Authentication

Purpose: external identity login, token lifecycle, provider linking, and current identity.

Endpoints:

- `GET /api/v1/auth/providers` — list enabled Google, Microsoft, and Facebook providers.
- `GET /api/v1/auth/{provider}/start` — begin external OAuth/OIDC login.
- `GET /api/v1/auth/{provider}/callback` — planned secure callback.

Security: no local password authentication. Uses OAuth authorization code flow with PKCE, state, nonce, issuer, audience, signature, and expiry validation.

## Households

Purpose: household ownership, membership, roles, invitations, and tenant isolation.

Planned resources:

- `GET /api/v1/households/household`
- `GET /api/v1/households/members`
- `POST /api/v1/households/invitations`
- `POST /api/v1/households/roles`

Security: every query is restricted to the authenticated household. Role changes require owner/adult authorization and audit logging.

## Family

Purpose: family profiles and relationships.

Planned resources:

- `GET /api/v1/family/members`
- `POST /api/v1/family/members`
- `GET /api/v1/family/relationships`
- `POST /api/v1/family/relationships`

Security: sensitive profile fields require explicit member permission. Health and contact data must not be exposed through broad AI retrieval.

## Calendar

Purpose: events, availability, reminders, and calendar synchronization.

Planned resources:

- `GET /api/v1/calendar/events`
- `GET /api/v1/calendar/today`
- `GET /api/v1/calendar/availability`
- `POST /api/v1/calendar/events`

AI examples: “What is scheduled today?” and “Create a dentist appointment.” Writes require validation and confirmation when ambiguity exists.

## Tasks

Purpose: household tasks and completion tracking.

Implemented resources:

- `GET /api/v1/tasks/today` — requires `tasks:read`.
- `POST /api/v1/tasks` — requires `tasks:write`; body: `{ "title": "...", "due_at": "..." }`.
- `POST /api/v1/tasks/complete` — requires `tasks:write`; body: `{ "id": 1 }`.

The current development implementation uses SQLite. Production migration to PostgreSQL and authenticated household membership remains pending.

## Vehicles

Purpose: vehicles, maintenance, parts, documents, vendors, plans, and events.

Planned resources:

- `GET /api/v1/vehicles/vehicles`
- `GET /api/v1/vehicles/maintenance`
- `GET /api/v1/vehicles/documents`
- `GET /api/v1/vehicles/events`

AI examples: “When is the next service due?” and “Find the warranty document.” Document retrieval must enforce household permissions.

## Finance

Purpose: assets, bills, budgets, income, savings, debts, transactions, and financial diary entries.

Planned resources:

- `GET /api/v1/finance/assets`
- `GET /api/v1/finance/bills`
- `GET /api/v1/finance/budgets`
- `GET /api/v1/finance/income`
- `GET /api/v1/finance/debts`
- `GET /api/v1/finance/diary`

Security: finance data requires a dedicated scope. Payment, deletion, sharing, or external communication always requires explicit confirmation.

## Health

Purpose: health records, measurements, plans, and wellness information.

Planned resources:

- `GET /api/v1/health/records`
- `GET /api/v1/health/measurements`
- `GET /api/v1/health/plans`

Security: health data is private by default. AI responses must disclose uncertainty and must not be treated as medical diagnosis.

## Journal

Purpose: private journal entries, memories, and semantic search.

Planned resources:

- `GET /api/v1/journal/entries`
- `POST /api/v1/journal/entries`
- `POST /api/v1/journal/search`

RAG: journal content is indexed with household/user ownership metadata and filtered before retrieval.

## Notifications

Purpose: notification preferences, delivery history, scheduled reminders, and family announcements.

Planned resources:

- `GET /api/v1/notifications/preferences`
- `GET /api/v1/notifications/deliveries`
- `POST /api/v1/notifications/send`

Security: outbound messages require recipient validation and confirmation for sensitive content.

## Devices

Purpose: smart-home entities, states, services, and integration mapping.

Implemented resources:

- `GET /api/v1/devices/entities` — requires `devices:read`; lists Home Assistant entities with friendly names and domains.
- `GET /api/v1/devices/states?domain=light` — requires `devices:read`; proxies Home Assistant state data with optional domain filtering.
- `POST /api/v1/devices/services` — requires `devices:write`; body: `{ "domain": "light", "service": "turn_on", "entity_id": "light.kitchen", "data": {} }`.
- `POST /api/v1/devices/announce` — requires `devices:write`; body: `{ "message": "Dinner is ready" }`; sends Home Assistant TTS to the configured announcement media player.

Home Assistant is the preferred device abstraction. Device actions require allowlisted services, household authorization, and audit events. Configure `HOME_ASSISTANT_URL`, `HOME_ASSISTANT_TOKEN`, `ROUTINA_DEVICE_ALLOWED_SERVICES`, `ROUTINA_ANNOUNCEMENT_MEDIA_PLAYER`, and `ROUTINA_TTS_ENTITY` in the environment.

## Reporting

Purpose: daily and weekly household summaries for dashboards, automations, and AI briefings.

Implemented resources:

- `GET /api/v1/reports/daily?date=YYYY-MM-DD` — requires `reports:read`; returns task counts for the requested date.
- `GET /api/v1/reports/weekly?week_start=YYYY-MM-DD` — requires `reports:read`; returns task counts for the week starting on the requested date.

The current reporting slice summarizes the SQLite task table only. Future reporting should add calendar, finance, health, vehicles, notifications, and trend deltas after those modules have production repositories.

## AI and RAG

Purpose: natural-language interaction, tool calling, document retrieval, and citations.

The AI layer must call authorized module APIs. It must not connect directly to databases. SQL remains authoritative for current state; RAG is used for documents, explanations, and historical context.

Sensitive or destructive actions require explicit confirmation before execution.

## Administration and observability

Purpose: audit, authentication events, errors, metrics, diagnostics, and exports.

Implemented foundation:

- `GET /api/v1/admin/logs?type=audit_events`
- `GET /api/v1/admin/logs?type=auth_events`
- `GET /api/v1/admin/logs?type=error_events`

All require `admin:read`. Exported logs may include troubleshooting context but must exclude passwords, tokens, secrets, cookies, and authorization headers.
