<?php

declare(strict_types=1);

namespace Routina\Core;

final class Security
{
    public static function bootstrap(): void
    {
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', '1');
        ini_set('session.cookie_samesite', 'Lax');

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('X-Request-Id: ' . self::requestId());
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function requestId(): string
    {
        static $id;
        return $id ??= bin2hex(random_bytes(16));
    }
}
