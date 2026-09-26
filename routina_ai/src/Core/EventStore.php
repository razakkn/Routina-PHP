<?php

declare(strict_types=1);

namespace Routina\Core;

use PDO;

final class EventStore
{
    public function __construct(private readonly PDO $db) {
        $this->db->exec('CREATE TABLE IF NOT EXISTS audit_events (id INTEGER PRIMARY KEY AUTOINCREMENT, actor TEXT, household_id TEXT, action TEXT NOT NULL, resource_type TEXT NOT NULL, resource_id TEXT, request_id TEXT NOT NULL, result TEXT NOT NULL, metadata TEXT NOT NULL DEFAULT "{}", created_at TEXT NOT NULL)');
        $this->db->exec('CREATE TABLE IF NOT EXISTS auth_events (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id TEXT, provider TEXT, event_type TEXT NOT NULL, provider_subject TEXT, email TEXT, ip_address TEXT, user_agent TEXT, request_id TEXT NOT NULL, metadata TEXT NOT NULL DEFAULT "{}", created_at TEXT NOT NULL)');
        $this->db->exec('CREATE TABLE IF NOT EXISTS error_events (id INTEGER PRIMARY KEY AUTOINCREMENT, severity TEXT NOT NULL, code TEXT NOT NULL, message TEXT NOT NULL, exception_type TEXT, route TEXT, method TEXT, actor TEXT, household_id TEXT, request_id TEXT NOT NULL, stack_trace TEXT, metadata TEXT NOT NULL DEFAULT "{}", created_at TEXT NOT NULL)');
        $this->db->exec('CREATE TABLE IF NOT EXISTS log_exports (id TEXT PRIMARY KEY, requested_by TEXT NOT NULL, log_type TEXT NOT NULL, start_at TEXT NOT NULL, end_at TEXT NOT NULL, status TEXT NOT NULL, row_count INTEGER, created_at TEXT NOT NULL)');
    }

    public function audit(string $action, string $resourceType, string $result, array $context = []): void
    {
        $this->insert('audit_events', array_merge($context, compact('action', 'resourceType', 'result')));
    }

    public function auth(string $eventType, array $context = []): void
    {
        $this->insert('auth_events', array_merge($context, ['eventType' => $eventType]));
    }

    public function error(string $severity, string $code, string $message, array $context = []): void
    {
        $this->insert('error_events', array_merge($context, compact('severity', 'code', 'message')));
    }

    public function recent(string $type, int $limit = 100): array
    {
        $allowed = ['audit_events', 'auth_events', 'error_events'];
        if (!in_array($type, $allowed, true)) {
            throw new \InvalidArgumentException('Unsupported event type');
        }
        $limit = max(1, min(500, $limit));
        return $this->db->query("SELECT * FROM $type ORDER BY id DESC LIMIT $limit")->fetchAll() ?: [];
    }

    private function insert(string $table, array $data): void
    {
        $map = [
            'resourceType' => 'resource_type', 'resourceId' => 'resource_id', 'requestId' => 'request_id',
            'householdId' => 'household_id', 'eventType' => 'event_type', 'userId' => 'user_id',
            'ipAddress' => 'ip_address', 'userAgent' => 'user_agent', 'exceptionType' => 'exception_type',
            'stackTrace' => 'stack_trace',
        ];
        $normalized = [];
        foreach ($data as $key => $value) {
            $normalized[$map[$key] ?? $key] = $value;
        }
        $normalized['request_id'] ??= Security::requestId();
        $normalized['created_at'] = gmdate('c');
        $normalized['metadata'] = json_encode($normalized['metadata'] ?? [], JSON_THROW_ON_ERROR);
        $columns = array_keys($normalized);
        $params = array_map(static fn (string $column): string => ':' . $column, $columns);
        $statement = $this->db->prepare('INSERT INTO ' . $table . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', $params) . ')');
        $statement->execute(array_combine($params, array_values($normalized)));
    }
}
