<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use Routina\Core\JsonResponse;
use Routina\Core\Router;
use Routina\Core\Authenticator;
use Routina\Core\ApiCatalog;
use Routina\Auth\ProviderCatalog;
use Routina\Auth\OAuthFlow;
use Routina\Core\Database;
use Routina\Core\EventStore;
use Routina\Domain\Devices\DeviceService;
use Routina\Domain\Reports\ReportingService;
use Routina\Domain\Tasks\TaskService;

$router = new Router();
$tasks = new TaskService();
$devices = new DeviceService();
$reports = new ReportingService();
$events = new EventStore(Database::connection());

$router->get('/', static fn (): JsonResponse => JsonResponse::ok([
    'service' => 'routina-ai',
    'status' => 'ok',
    'endpoints' => ['/health', '/api/v1/capabilities'],
]));

$router->get('/health', static fn (): JsonResponse => JsonResponse::ok([
    'service' => 'routina-ai',
    'status' => 'ok',
    'version' => '0.1.0',
]));

$router->get('/api/v1/capabilities', static fn (): JsonResponse => JsonResponse::ok([
    'commands' => [
        'list_today_events',
        'create_task',
        'complete_task',
        'list_devices',
        'call_device_service',
        'announce_at_home',
        'daily_report',
        'weekly_report',
        'search_household_knowledge',
    ],
    'integrations' => ['alexa', 'google_home', 'home_assistant'],
    'modules' => [
        'auth', 'households', 'family', 'calendar', 'tasks', 'vehicles',
        'finance', 'health', 'journal', 'notifications', 'devices', 'reports', 'admin',
    ],
]));

$router->get('/api/v1/modules', static fn (): JsonResponse => JsonResponse::ok(['data' => [
    ['name' => 'auth', 'status' => 'planned', 'base_path' => '/api/v1/auth'],
    ['name' => 'households', 'status' => 'planned', 'base_path' => '/api/v1/households'],
    ['name' => 'family', 'status' => 'planned', 'base_path' => '/api/v1/family'],
    ['name' => 'calendar', 'status' => 'planned', 'base_path' => '/api/v1/calendar'],
    ['name' => 'tasks', 'status' => 'active', 'base_path' => '/api/v1/tasks'],
    ['name' => 'vehicles', 'status' => 'planned', 'base_path' => '/api/v1/vehicles'],
    ['name' => 'finance', 'status' => 'planned', 'base_path' => '/api/v1/finance'],
    ['name' => 'health', 'status' => 'planned', 'base_path' => '/api/v1/health'],
    ['name' => 'journal', 'status' => 'planned', 'base_path' => '/api/v1/journal'],
    ['name' => 'notifications', 'status' => 'planned', 'base_path' => '/api/v1/notifications'],
    ['name' => 'devices', 'status' => 'active', 'base_path' => '/api/v1/devices'],
    ['name' => 'reports', 'status' => 'active', 'base_path' => '/api/v1/reports'],
    ['name' => 'admin', 'status' => 'planned', 'base_path' => '/api/v1/admin'],
]]));

$router->get('/api/v1/openapi.json', static fn (): JsonResponse => JsonResponse::ok(ApiCatalog::openApi()));

$router->get('/api/v1/auth/providers', static fn (): JsonResponse => JsonResponse::ok([
    'data' => ProviderCatalog::publicList(),
]));

foreach (['google', 'microsoft', 'facebook'] as $provider) {
    $router->get('/api/v1/auth/' . $provider . '/start', static function () use ($provider): never {
        try {
            header('Location: ' . OAuthFlow::begin($provider), true, 302);
            exit;
        } catch (InvalidArgumentException|RuntimeException $exception) {
            (new JsonResponse(['error' => [
                'code' => 'oauth_unavailable',
                'message' => $exception->getMessage(),
            ]], 503))->send();
        }
    });
}

$router->get('/api/v1/admin/logs', static function () use ($events): JsonResponse {
    Authenticator::require('admin:read');
    $type = (string) ($_GET['type'] ?? 'audit_events');
    $limit = (int) ($_GET['limit'] ?? 100);
    return JsonResponse::ok(['data' => $events->recent($type, $limit)]);
});

$router->get('/api/v1/devices/entities', static function () use ($devices): JsonResponse {
    Authenticator::require('devices:read');
    return JsonResponse::ok(['data' => $devices->entities()]);
});

$router->get('/api/v1/devices/states', static function () use ($devices): JsonResponse {
    Authenticator::require('devices:read');
    $domain = isset($_GET['domain']) ? (string) $_GET['domain'] : null;
    return JsonResponse::ok(['data' => $devices->states($domain)]);
});

$router->post('/api/v1/devices/services', static function () use ($devices, $events): JsonResponse {
    $auth = Authenticator::require('devices:write');
    $payload = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($payload)) {
        return new JsonResponse(['error' => 'Invalid JSON'], 400);
    }

    try {
        $result = $devices->callService(
            (string) ($payload['domain'] ?? ''),
            (string) ($payload['service'] ?? ''),
            isset($payload['entity_id']) ? (string) $payload['entity_id'] : null,
            isset($payload['data']) && is_array($payload['data']) ? $payload['data'] : [],
        );
        $events->audit('device.service_called', 'home_assistant_service', 'allowed', [
            'actor' => $auth->subject,
            'household_id' => $auth->householdId,
            'metadata' => ['domain' => $payload['domain'] ?? '', 'service' => $payload['service'] ?? '', 'entity_id' => $payload['entity_id'] ?? null],
        ]);
        return JsonResponse::ok(['data' => $result]);
    } catch (InvalidArgumentException|RuntimeException $exception) {
        return new JsonResponse(['error' => $exception->getMessage()], 422);
    }
});

$router->post('/api/v1/devices/announce', static function () use ($devices, $events): JsonResponse {
    $auth = Authenticator::require('devices:write');
    $payload = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($payload)) {
        return new JsonResponse(['error' => 'Invalid JSON'], 400);
    }

    try {
        $result = $devices->announce(
            (string) ($payload['message'] ?? ''),
            isset($payload['media_player_entity_id']) ? (string) $payload['media_player_entity_id'] : null,
            isset($payload['tts_entity_id']) ? (string) $payload['tts_entity_id'] : null,
        );
        $events->audit('device.announcement_sent', 'home_assistant_tts', 'allowed', [
            'actor' => $auth->subject,
            'household_id' => $auth->householdId,
            'metadata' => ['message_length' => strlen((string) ($payload['message'] ?? ''))],
        ]);
        return JsonResponse::ok(['data' => $result]);
    } catch (InvalidArgumentException|RuntimeException $exception) {
        return new JsonResponse(['error' => $exception->getMessage()], 422);
    }
});

$router->get('/api/v1/reports/daily', static function () use ($reports): JsonResponse {
    $auth = Authenticator::require('reports:read');
    $date = isset($_GET['date']) ? (string) $_GET['date'] : null;
    return JsonResponse::ok(['data' => $reports->daily($auth->householdId, $date)]);
});

$router->get('/api/v1/reports/weekly', static function () use ($reports): JsonResponse {
    $auth = Authenticator::require('reports:read');
    $weekStart = isset($_GET['week_start']) ? (string) $_GET['week_start'] : null;
    return JsonResponse::ok(['data' => $reports->weekly($auth->householdId, $weekStart)]);
});

$router->get('/api/v1/tasks/today', static function () use ($tasks): JsonResponse {
    $auth = Authenticator::require('tasks:read');
    return JsonResponse::ok(['data' => $tasks->today($auth->householdId)]);
});

$router->post('/api/v1/tasks', static function () use ($tasks): JsonResponse {
    $auth = Authenticator::require('tasks:write');
    $payload = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($payload)) {
        (new JsonResponse(['error' => 'Invalid JSON'], 400))->send();
    }

    try {
        return new JsonResponse(['data' => $tasks->create(
            (string) ($payload['title'] ?? ''),
            // Temporary development principal. Replace with authenticated household context
            // before enabling multi-user or external integrations.
            $auth->householdId,
            isset($payload['due_at']) ? (string) $payload['due_at'] : null,
        )], 201);
    } catch (InvalidArgumentException $exception) {
        return new JsonResponse(['error' => $exception->getMessage()], 422);
    }
});

$router->post('/api/v1/tasks/complete', static function () use ($tasks): JsonResponse {
    $auth = Authenticator::require('tasks:write');
    $payload = json_decode(file_get_contents('php://input') ?: '{}', true);
    $id = (int) (is_array($payload) ? ($payload['id'] ?? 0) : 0);
    if ($id < 1) {
        return new JsonResponse(['error' => 'id is required'], 422);
    }

    try {
        return JsonResponse::ok(['data' => $tasks->complete($id, $auth->householdId)]);
    } catch (RuntimeException $exception) {
        return new JsonResponse(['error' => $exception->getMessage()], 404);
    }
});

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'
);
