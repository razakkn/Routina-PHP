# API contract and security baseline

All endpoints are versioned under `/api/v1`. The following module boundaries cover the current platform:

| Module | Read examples | Write examples |
|---|---|---|
| Auth | current identity | sign-in, token refresh, revoke |
| Households | household, members, roles | invite, role change |
| Family | members, relationships | create, update, remove |
| Calendar | events, today | create, update, cancel |
| Tasks | open tasks, today | create, complete, delete |
| Vehicles | vehicles, service history | service record, reminder |
| Finance | summaries, bills, budgets | create, update, archive |
| Health | measurements, plans | record measurement, update plan |
| Journal | entries, search | create, update, archive |
| Notifications | preferences, delivery history | send, schedule, cancel |
| Devices | entities, state | execute approved device action |
| Admin | audit and metrics | user/household administration |

## Observability APIs

Protected admin endpoints provide:

- `GET /api/v1/admin/audit` — authorized business/security actions
- `GET /api/v1/admin/auth-events` — login, logout, token, and identity events
- `GET /api/v1/admin/errors` — sanitized application errors
- `POST /api/v1/admin/log-exports` — queue a time-bounded export
- `GET /api/v1/admin/log-exports/{id}` — export status and expiring download metadata

Exports are asynchronous, scope-limited, time-bounded, and may include full troubleshooting context, including identity and request metadata. They must always strip passwords, access tokens, refresh tokens, client secrets, session secrets, cookies, authorization headers, and equivalent credentials. Export requests and downloads are audited.

## Required controls

- OAuth 2.1/OIDC for human and integration identities.
- Every non-health endpoint requires `Authorization: Bearer <token>`; production tokens are verified against a password hash and carry scopes plus household context.
- Human authentication is external-provider-only: Google OIDC, Microsoft OIDC, or Facebook OAuth. There is no local password login or local demo identity.
- Use authorization-code flow with PKCE, state, nonce, exact redirect URI allowlists, issuer/audience/signature/expiry validation, and provider subject IDs as the stable identity key.
- Never use email alone as an account identity key; email is an attribute and may be unverified or changeable at a provider.
- Short-lived access tokens, refresh rotation, revocation, and scoped credentials.
- Tenant isolation on every query using `household_id` from the authenticated principal; never trust a client-supplied household ID.
- Server-side authorization for every object and action (deny by default).
- Strict JSON schema validation, maximum body size, pagination limits, and allowlisted sort/filter fields.
- Prepared statements only; no SQL assembled from request values.
- Idempotency keys for external and retryable writes.
- CSRF protection for browser cookie sessions; bearer-only API integrations.
- Rate limits per identity, integration, IP, and expensive AI/RAG operation.
- Audit events for reads of sensitive data and all writes.
- Secrets only from environment/secret manager; never from source or client payloads.
- Generic production errors with a request ID; detailed errors only in protected logs.
- AI tools call these APIs and never access repositories or databases directly.

## Sensitive action policy

Financial changes, health-data sharing, destructive operations, external messages, and device actions with safety impact require explicit confirmation and an audit record.
