# Routina AI

Parallel, API-first rebuild of Routina. The existing `routina_php` application is intentionally left untouched.

## Direction

Routina AI is organized around household commands and events. Web, mobile, Alexa, Google Home, Home Assistant, and AI clients all call the same versioned API instead of implementing business rules themselves.

```text
Clients → integration adapters → /api/v1 → domain services → database/events
                                      ↘ AI tools → RAG retrieval
```

## Initial scaffold

- `public/` — HTTP entry point
- `src/Core/` — configuration, request/response, authentication boundaries
- `src/Domain/` — household business capabilities
- `src/AI/` — tool contracts and RAG boundary
- `src/Integrations/` — Alexa, Google Home, and Home Assistant adapters
- `docs/` — architecture and API decisions
- `storage/` — local runtime data only

## Local run

```powershell
php -S localhost:8095 -t public public/index.php
```

Then open `http://localhost:8095/health`.

## First API slice

Task endpoints require bearer authentication. For local-only development, set `APP_ENV=local` and `ALLOW_LOCAL_DEMO_AUTH=1`. Never enable that flag outside local development.

```powershell
curl -X POST http://localhost:8095/api/v1/tasks `
  -H 'Content-Type: application/json' `
  -d '{"title":"Review family calendar"}'

curl http://localhost:8095/api/v1/tasks/today

curl -X POST http://localhost:8095/api/v1/tasks/complete `
  -H 'Content-Type: application/json' `
  -d '{"id":1}'
```

## Next build milestones

1. Add PostgreSQL migrations and repository interfaces.
2. Implement OAuth/OIDC identities and household permissions.
3. Implement tasks, calendar, and household events.
4. Add AI tools with confirmation policies.
5. Add document ingestion and permission-aware RAG.
6. Add Home Assistant, Alexa, and Google adapters.

Never put provider secrets in this folder or commit `.env` files.

If returning after a pause, start with [PROJECT_STATUS.md](docs/PROJECT_STATUS.md). See [MODULES.md](docs/MODULES.md) for module usage and [PENDING.md](docs/PENDING.md) for the continuation checklist.
