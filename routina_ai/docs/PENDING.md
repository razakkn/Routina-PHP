# Pending build tasks

This file is the continuation note for the Routina AI rebuild.

Project state and restart instructions are recorded in [PROJECT_STATUS.md](PROJECT_STATUS.md). When completing work, update this checklist in the same commit so it remains the source of truth for future GPT sessions.


## Highest priority

- [ ] Implement OAuth callbacks for Google, Microsoft, and Facebook.
- [ ] Validate authorization code, PKCE, state, nonce, issuer, audience, signatures, expiry, and provider subject.
- [ ] Persist users and external identities in PostgreSQL.
- [ ] Issue, rotate, revoke, and expire Routina access/refresh tokens.
- [ ] Implement household membership and role authorization.
- [ ] Replace the temporary `demo` household with authenticated context.

## API modules

- [x] Tasks: initial SQLite-backed create, list, and complete operations.
- [ ] Households and family APIs.
- [ ] Calendar API and external calendar synchronization.
- [ ] Vehicles API and document handling.
- [ ] Finance API with sensitive-action confirmation.
- [ ] Health API with private-by-default access controls.
- [ ] Journal API and permission-aware semantic search.
- [ ] Notifications API and delivery workers.
- [x] Devices API and Home Assistant adapter: entities, states, allowlisted service calls, and TTS announcements.
- [x] Reports: daily and weekly task summaries.

## AI and RAG

- [ ] Define typed AI tool schemas for every write operation.
- [ ] Add confirmation policy engine.
- [ ] Add document upload, extraction, chunking, indexing, and deletion.
- [ ] Add permission-filtered retrieval and source citations.
- [ ] Add prompt-injection and data-exfiltration tests.

## Observability and security

- [x] Request IDs and generic API errors.
- [x] Event-store foundation for audit, auth, and error events.
- [ ] Automatically emit auth events from OAuth callbacks.
- [ ] Automatically emit audit events from every write operation.
- [ ] Build asynchronous log export jobs and expiring downloads.
- [ ] Add rate limiting, idempotency keys, pagination, and schema validation.
- [ ] Add automated authorization, injection, CSRF, replay, and tenant-isolation tests.

## Operations

- [ ] Add PostgreSQL migration runner and production configuration.
- [ ] Add queue/worker process for notifications, exports, and indexing.
- [ ] Add CI checks for linting, tests, dependency audits, and secret scanning.
- [ ] Containerize the parallel service and replace FTP deployment for this version.
