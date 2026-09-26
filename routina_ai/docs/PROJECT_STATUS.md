# Routina AI parked-project status

Last reviewed: 2026-09-26

## Where the project is parked

- Development branch: `api-development`
- The API-first rebuild lives in `routina_ai/` and is intentionally separate from the existing PHP application.
- This branch is development-only. Nothing in `routina_ai/` has been deployed.
- The existing application still uses FTP deployment. Never upload it without confirming the environment, remote docroot, and whether `config/` is included.

## Implemented foundation

- API versioning under `/api/v1` and a health endpoint.
- JSON routing, responses, request IDs, and generic error handling.
- Bearer authentication boundary with scopes and household context.
- Google, Microsoft, and Facebook provider discovery and OAuth start flow with PKCE, state, and nonce generation.
- Initial SQLite-backed task create, list-today, and complete operations.
- Event-store foundation for audit, authentication, and error events.
- Admin log-reading endpoints.
- Initial PostgreSQL identity and household migration design.
- Architecture, authentication, API, data-model, and module documentation.

## Current limitations

- OAuth callbacks and production token lifecycle are not implemented.
- The task implementation uses a temporary `demo` household and SQLite.
- PostgreSQL migrations are not runnable yet.
- There is no automated test suite, CI pipeline, queue worker, or production deployment setup.
- The remaining domain modules and AI/RAG layer are designs only.

## Resume here

1. Read this file, `README.md`, `docs/ARCHITECTURE.md`, `docs/AUTHENTICATION.md`, and `docs/PENDING.md`.
2. Run `composer install` inside `routina_ai/` if `vendor/` is absent.
3. Copy `.env.example` to `.env` and use local-only credentials.
4. Run PHP syntax checks and start the service with:

   ```powershell
   php -S localhost:8095 -t public public/index.php
   ```

5. Verify `/health`, then begin with the first unchecked item in the highest-priority section of `docs/PENDING.md`.

## Recommended first development slice

Implement one provider callback end-to-end, preferably Google, behind interfaces that Microsoft and Facebook can reuse. The slice should validate OAuth/OIDC responses, persist a user and external identity in PostgreSQL, create a household membership, and issue short-lived Routina access tokens plus rotating refresh tokens. Add authorization and tenant-isolation tests before expanding the domain modules.

## Rules for future GPTs

- Do not add secrets, `.env`, local databases, logs, uploads, or `vendor/` to Git.
- Do not let AI or integration adapters access storage directly; they must call authorized module APIs.
- Scope every data query to the authenticated household and user permissions.
- Require explicit confirmation for sensitive, destructive, financial, device-control, sharing, or outbound-message actions.
- Emit audit events for writes and never log tokens, passwords, secrets, cookies, or authorization headers.
- Keep `docs/PENDING.md` updated in the same commit as completed work.
