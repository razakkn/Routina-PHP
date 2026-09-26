<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Routina\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Domain/Tasks/TaskService.php';

\Routina\Core\Security::bootstrap();
\Routina\Core\ApiError::register();
