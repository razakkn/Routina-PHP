<?php

declare(strict_types=1);

namespace Routina\Core;

use Throwable;

final class ApiError
{
    public static function register(): void
    {
        set_exception_handler(static function (Throwable $exception): never {
            error_log('Unhandled API exception [' . Security::requestId() . ']: ' . $exception->getMessage());
            (new JsonResponse(['error' => [
                'code' => 'internal_error',
                'message' => 'An unexpected error occurred.',
                'request_id' => Security::requestId(),
            ]], 500))->send();
        });
    }
}
