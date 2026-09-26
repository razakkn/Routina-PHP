<?php

declare(strict_types=1);

namespace Routina\Auth;

use Routina\Core\Database;

final class OAuthFlow
{
    public static function begin(string $provider): string
    {
        $catalog = ProviderCatalog::all();
        if (!isset($catalog[$provider])) {
            throw new \InvalidArgumentException('Unsupported provider');
        }

        $config = $catalog[$provider];
        $clientId = (string) getenv($config['client_id_env']);
        $redirectUri = (string) getenv($config['redirect_uri_env']);
        if ($clientId === '' || $redirectUri === '') {
            throw new \RuntimeException('Provider is not configured');
        }
        if (!filter_var($redirectUri, FILTER_VALIDATE_URL) || parse_url($redirectUri, PHP_URL_SCHEME) !== 'https') {
            throw new \RuntimeException('OAuth redirect URI must be HTTPS');
        }

        $state = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $nonce = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $expires = gmdate('c', time() + 600);

        $db = Database::connection();
        $db->exec('CREATE TABLE IF NOT EXISTS oauth_states (state_hash TEXT PRIMARY KEY, provider TEXT NOT NULL, nonce_hash TEXT NOT NULL, redirect_uri TEXT NOT NULL, session_hash TEXT NOT NULL, expires_at TEXT NOT NULL, consumed_at TEXT NULL)');
        $statement = $db->prepare('INSERT INTO oauth_states (state_hash, provider, nonce_hash, redirect_uri, session_hash, expires_at) VALUES (:state_hash, :provider, :nonce_hash, :redirect_uri, :session_hash, :expires_at)');
        $statement->execute([
            'state_hash' => hash('sha256', $state),
            'provider' => $provider,
            'nonce_hash' => hash('sha256', $nonce),
            'redirect_uri' => $redirectUri,
            'session_hash' => hash('sha256', session_id()),
            'expires_at' => $expires,
        ]);

        $authorizationEndpoint = match ($provider) {
            'google' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'microsoft' => 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize',
            'facebook' => 'https://www.facebook.com/v20.0/dialog/oauth',
        };
        $scope = implode(' ', $config['scopes']);
        $parameters = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope,
            'state' => $state,
        ];
        if ($provider !== 'facebook') {
            $parameters['nonce'] = $nonce;
        }

        return $authorizationEndpoint . '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
    }
}
