# Authentication design

## Human login

Routina uses external identity providers only. The backend owns the Routina account and household authorization; providers only prove identity.

Supported providers:

- Google OIDC: issuer and JWKS discovery from Google's OIDC configuration.
- Microsoft OIDC: tenant-configured Microsoft identity platform discovery.
- Facebook OAuth: authorization-code exchange followed by server-side profile/token validation.

The provider availability endpoint is:

```text
GET /api/v1/auth/providers
```

It returns provider names and enabled status only. It never returns client secrets or access tokens.

Authorization starts at:

```text
GET /api/v1/auth/google/start
GET /api/v1/auth/microsoft/start
GET /api/v1/auth/facebook/start
```

Each request creates a one-time, 10-minute state record. Only a SHA-256 hash of state and nonce values is stored. The browser is redirected using an HTTPS allowlisted callback URI.

## Callback contract

Provider callbacks will be exposed as:

```text
GET /api/v1/auth/google/callback
GET /api/v1/auth/microsoft/callback
GET /api/v1/auth/facebook/callback
```

The implementation must reject callbacks when `state` is missing, expired, already consumed, or does not match the initiating browser session. OIDC providers must validate the ID token using discovery/JWKS metadata and verify issuer, audience, nonce, signature, and expiry. Facebook must validate the exchanged access token server-side before accepting profile data.

After validation, the provider subject is looked up in an `identities` table. A new identity is never silently merged into an existing account solely because the email matches.

The provider adapter returns a normalized identity:

```text
provider
provider_subject
email
email_verified
display_name
avatar_url
```

Account linking requires an already authenticated Routina session or explicit verified-account recovery. An email match alone must never silently merge accounts.

## API access

Browser/mobile clients use short-lived Routina access tokens with refresh-token rotation. Alexa, Home Assistant, and other server integrations use separately scoped service credentials. Service credentials cannot log in as a human or bypass household authorization.

## Required flow protections

- Authorization Code + PKCE
- Cryptographically random state and nonce
- Exact redirect URI allowlists
- Provider issuer, audience, signature, nonce, state, expiry, and email verification checks
- Key discovery caching with rotation support
- Refresh token encryption and revocation
- Provider unlink/recovery audit events
