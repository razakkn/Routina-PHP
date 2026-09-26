# Identity and household data model

Core tables for the next migration:

- `users`: Routina account and lifecycle state
- `identities`: `provider`, `provider_subject`, `user_id`, verified claims, timestamps; unique on provider + subject
- `households`: household ownership and settings
- `household_members`: user, household, role, status, timestamps; unique on user + household
- `oauth_states`: hashed state, provider, nonce, redirect URI, expiry, consumed timestamp, browser-session binding
- `refresh_tokens`: hash only, user/client, expiry, rotation/revocation metadata
- `audit_events`: actor, household, action, resource, request ID, result, timestamp
- `auth_events`: login lifecycle, provider, safe identity hashes, request ID, timestamp
- `error_events`: sanitized error code, route, severity, request ID, and protected diagnostic detail
- `log_exports`: authorized asynchronous export jobs with expiry and row count

Never store provider access tokens or refresh tokens in plaintext. Encrypt tokens when provider API access is required and store encryption keys outside the database.

## Analytics rules

Use stable event names and UTC timestamps. Troubleshooting and analytics exports may include provider subjects, email addresses, IP addresses, user agents, routes, metadata, and stack traces when the requester has the required administrator scope. Never include passwords, access tokens, refresh tokens, client secrets, session secrets, cookies, authorization headers, or equivalent credentials. Apply retention windows by event type and record every export in `audit_events`.
