-- PostgreSQL migration. Apply through a migration runner, never by request handlers.
CREATE TABLE users (
    id BIGSERIAL PRIMARY KEY,
    display_name TEXT NOT NULL DEFAULT '',
    email TEXT,
    email_verified_at TIMESTAMPTZ,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended', 'deleted')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE identities (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id),
    provider TEXT NOT NULL CHECK (provider IN ('google', 'microsoft', 'facebook')),
    provider_subject TEXT NOT NULL,
    email TEXT,
    claims JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    last_login_at TIMESTAMPTZ,
    UNIQUE (provider, provider_subject)
);

CREATE TABLE households (
    id UUID PRIMARY KEY,
    name TEXT NOT NULL,
    created_by BIGINT NOT NULL REFERENCES users(id),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE household_members (
    household_id UUID NOT NULL REFERENCES households(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    role TEXT NOT NULL CHECK (role IN ('owner', 'adult', 'member', 'child', 'guest')),
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('invited', 'active', 'removed')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (household_id, user_id)
);

CREATE TABLE oauth_states (
    state_hash TEXT PRIMARY KEY,
    provider TEXT NOT NULL,
    nonce_hash TEXT NOT NULL,
    redirect_uri TEXT NOT NULL,
    session_hash TEXT NOT NULL,
    expires_at TIMESTAMPTZ NOT NULL,
    consumed_at TIMESTAMPTZ
);

CREATE TABLE audit_events (
    id BIGSERIAL PRIMARY KEY,
    actor_user_id BIGINT REFERENCES users(id),
    household_id UUID REFERENCES households(id),
    action TEXT NOT NULL,
    resource_type TEXT NOT NULL,
    resource_id TEXT,
    request_id TEXT NOT NULL,
    result TEXT NOT NULL CHECK (result IN ('allowed', 'denied', 'failed')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE auth_events (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT REFERENCES users(id),
    provider TEXT,
    event_type TEXT NOT NULL CHECK (event_type IN (
        'login_started', 'login_succeeded', 'login_failed',
        'logout', 'token_issued', 'token_refreshed', 'token_revoked',
        'identity_linked', 'identity_unlinked'
    )),
    provider_subject TEXT,
    email TEXT,
    ip_address INET,
    user_agent TEXT,
    request_id TEXT NOT NULL,
    metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX auth_events_created_at_idx ON auth_events (created_at);
CREATE INDEX auth_events_user_id_idx ON auth_events (user_id, created_at);

CREATE TABLE error_events (
    id BIGSERIAL PRIMARY KEY,
    severity TEXT NOT NULL CHECK (severity IN ('warning', 'error', 'critical')),
    code TEXT NOT NULL,
    message_safe TEXT NOT NULL,
    exception_type TEXT,
    route TEXT,
    method TEXT,
    actor_user_id BIGINT REFERENCES users(id),
    household_id UUID REFERENCES households(id),
    request_id TEXT NOT NULL,
    stack_trace TEXT,
    metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX error_events_created_at_idx ON error_events (created_at);
CREATE INDEX error_events_code_idx ON error_events (code, created_at);

CREATE TABLE log_exports (
    id UUID PRIMARY KEY,
    requested_by BIGINT NOT NULL REFERENCES users(id),
    log_type TEXT NOT NULL CHECK (log_type IN ('audit', 'auth', 'error', 'combined')),
    start_at TIMESTAMPTZ NOT NULL,
    end_at TIMESTAMPTZ NOT NULL,
    status TEXT NOT NULL CHECK (status IN ('queued', 'running', 'completed', 'failed', 'expired')),
    object_key TEXT,
    row_count BIGINT,
    expires_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    completed_at TIMESTAMPTZ
);
