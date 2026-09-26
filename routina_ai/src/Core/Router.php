<?php

declare(strict_types=1);

namespace Routina\Core;

final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $path): void
    {
        $handler = $this->routes[$method][$path] ?? null;
        if ($handler === null) {
            (new JsonResponse(['error' => [
                'code' => 'not_found',
                'message' => 'Route not found',
                'request_id' => Security::requestId(),
            ]], 404))->send();
        }

        $response = $handler();
        if ($response instanceof JsonResponse) {
            $response->send();
        }
    }
}
