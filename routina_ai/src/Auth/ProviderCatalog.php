<?php

declare(strict_types=1);

namespace Routina\Auth;

final class ProviderCatalog
{
    public static function all(): array
    {
        return [
            'google' => [
                'protocol' => 'oidc',
                'issuer' => 'https://accounts.google.com',
                'discovery' => 'https://accounts.google.com/.well-known/openid-configuration',
                'client_id_env' => 'ROUTINA_GOOGLE_CLIENT_ID',
                'redirect_uri_env' => 'ROUTINA_GOOGLE_REDIRECT_URI',
                'scopes' => ['openid', 'email', 'profile'],
            ],
            'microsoft' => [
                'protocol' => 'oidc',
                'issuer' => 'https://login.microsoftonline.com/common/v2.0',
                'discovery' => 'https://login.microsoftonline.com/common/v2.0/.well-known/openid-configuration',
                'client_id_env' => 'ROUTINA_MICROSOFT_CLIENT_ID',
                'redirect_uri_env' => 'ROUTINA_MICROSOFT_REDIRECT_URI',
                'scopes' => ['openid', 'email', 'profile'],
            ],
            'facebook' => [
                'protocol' => 'oauth2',
                'issuer' => 'https://www.facebook.com',
                'authorization_endpoint' => 'https://www.facebook.com/v20.0/dialog/oauth',
                'token_endpoint' => 'https://graph.facebook.com/v20.0/oauth/access_token',
                'client_id_env' => 'ROUTINA_FACEBOOK_CLIENT_ID',
                'redirect_uri_env' => 'ROUTINA_FACEBOOK_REDIRECT_URI',
                'scopes' => ['email', 'public_profile'],
            ],
        ];
    }

    public static function publicList(): array
    {
        $providers = [];
        foreach (self::all() as $name => $config) {
            $clientId = getenv($config['client_id_env']);
            $redirectUri = getenv($config['redirect_uri_env']);
            $providers[] = [
                'name' => $name,
                'protocol' => $config['protocol'],
                'enabled' => is_string($clientId) && $clientId !== '' && is_string($redirectUri) && $redirectUri !== '',
                'scopes' => $config['scopes'],
            ];
        }
        return $providers;
    }
}
