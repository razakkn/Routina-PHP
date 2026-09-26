<?php

declare(strict_types=1);

namespace Routina\Core;

final class ApiCatalog
{
    public static function modules(): array
    {
        return [
            'auth' => ['scope' => 'identity', 'resources' => ['me', 'sessions', 'providers']],
            'households' => ['scope' => 'households:read', 'resources' => ['household', 'members', 'roles', 'invitations']],
            'family' => ['scope' => 'family:read', 'resources' => ['members', 'relationships']],
            'calendar' => ['scope' => 'calendar:read', 'resources' => ['events', 'today', 'availability']],
            'tasks' => ['scope' => 'tasks:read', 'resources' => ['tasks', 'today']],
            'vehicles' => ['scope' => 'vehicles:read', 'resources' => ['vehicles', 'maintenance', 'documents', 'events']],
            'finance' => ['scope' => 'finance:read', 'resources' => ['assets', 'bills', 'budgets', 'income', 'debts', 'diary']],
            'health' => ['scope' => 'health:read', 'resources' => ['records', 'measurements', 'plans']],
            'journal' => ['scope' => 'journal:read', 'resources' => ['entries', 'search']],
            'notifications' => ['scope' => 'notifications:read', 'resources' => ['preferences', 'deliveries']],
            'devices' => ['scope' => 'devices:read', 'resources' => ['entities', 'states', 'services', 'announce']],
            'reports' => ['scope' => 'reports:read', 'resources' => ['daily', 'weekly']],
            'admin' => ['scope' => 'admin:read', 'resources' => ['audit', 'metrics', 'diagnostics']],
        ];
    }

    public static function openApi(): array
    {
        $paths = [
            '/health' => ['get' => ['summary' => 'Service health']],
            '/api/v1/capabilities' => ['get' => ['summary' => 'Capabilities']],
            '/api/v1/modules' => ['get' => ['summary' => 'Module catalog']],
        ];
        foreach (self::modules() as $module => $definition) {
            foreach ($definition['resources'] as $resource) {
                $path = "/api/v1/$module/$resource";
                $paths[$path] = [
                    'get' => ['summary' => "Read $module $resource", 'security' => [['bearerAuth' => []]]],
                    'post' => ['summary' => "Create or execute $module $resource", 'security' => [['bearerAuth' => []]]],
                ];
            }
        }
        return [
            'openapi' => '3.1.0',
            'info' => ['title' => 'Routina AI API', 'version' => '0.1.0'],
            'servers' => [['url' => '/']],
            'security' => [['bearerAuth' => []]],
            'components' => ['securitySchemes' => ['bearerAuth' => ['type' => 'http', 'scheme' => 'bearer']]],
            'paths' => $paths,
        ];
    }
}
