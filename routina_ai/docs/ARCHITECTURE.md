# Routina AI architecture

## Core contract

All clients use versioned commands and queries under `/api/v1`. The AI assistant uses the same API through a restricted tool registry.

## Safety policy

- Reads can execute immediately when authorized.
- Reversible writes require confirmation where user intent is ambiguous.
- Financial, health-sharing, destructive, and external-communication actions require explicit confirmation.
- Every tool call is logged with actor, household, scope, arguments hash, result, and correlation ID.

## Integration strategy

1. Authenticate the external platform with OAuth or a scoped token.
2. Resolve the external identity to a Routina user and household.
3. Normalize the request into a command.
4. Enforce authorization and confirmation policy.
5. Execute the domain service.
6. Emit an event and return a provider-specific response.

## RAG policy

Documents are indexed with `household_id`, `owner_id`, `visibility`, and `document_id` metadata. Retrieval must apply authorization filters before semantic search. Retrieved answers should cite their source document.
