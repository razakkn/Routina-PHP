<?php

declare(strict_types=1);

namespace Routina\Core;

final class Authenticator
{
    public static function require(string $scope = ''): AuthContext
    {
        $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/^Bearer\\s+(.+)$/i', $authorization, $matches) !== 1) {
            self::deny('missing_token', 'Bearer authentication is required');
        }

        $token = trim($matches[1]);
        $expectedHash = (string) getenv('ROUTINA_API_TOKEN_HASH');
        if ($expectedHash === '' || !password_verify($token, $expectedHash)) {
            self::deny('invalid_token', 'Authentication failed');
        }

        $scopes = array_values(array_filter(explode(' ', (string) getenv('ROUTINA_API_TOKEN_SCOPES'))));
        $context = new AuthContext(
            (string) (getenv('ROUTINA_API_TOKEN_SUBJECT') ?: 'service-account'),
            (string) (getenv('ROUTINA_API_TOKEN_HOUSEHOLD') ?: 'demo'),
            $scopes,
        );
        if ($scope !== '' && !$context->allows($scope)) {
            self::deny('insufficient_scope', 'The token lacks the required scope', 403);
        }
        return $context;
    }

    private static function deny(string $code, string $message, int $status = 401): never
    {
        (new JsonResponse(['error' => [
            'code' => $code,
            'message' => $message,
            'request_id' => Security::requestId(),
        ]], $status))->send();
    }
}
