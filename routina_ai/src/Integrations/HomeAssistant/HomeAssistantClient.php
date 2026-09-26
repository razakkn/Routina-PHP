<?php

declare(strict_types=1);

namespace Routina\Integrations\HomeAssistant;

final class HomeAssistantClient
{
    public function __construct(
        private readonly string $baseUrl = '',
        private readonly string $token = '',
    ) {}

    public static function fromEnvironment(): self
    {
        return new self(
            rtrim((string) getenv('HOME_ASSISTANT_URL'), '/'),
            (string) getenv('HOME_ASSISTANT_TOKEN'),
        );
    }

    public function states(): array
    {
        return $this->request('GET', '/api/states');
    }

    public function callService(string $domain, string $service, ?string $entityId = null, array $data = []): array
    {
        $payload = $data;
        if ($entityId !== null && $entityId !== '') {
            $payload['entity_id'] = $entityId;
        }

        return $this->request('POST', '/api/services/' . rawurlencode($domain) . '/' . rawurlencode($service), $payload);
    }

    private function request(string $method, string $path, ?array $payload = null): array
    {
        if ($this->baseUrl === '' || $this->token === '') {
            throw new \RuntimeException('Home Assistant is not configured');
        }

        $headers = [
            'Authorization: Bearer ' . $this->token,
            'Accept: application/json',
        ];
        $body = null;
        if ($payload !== null) {
            $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $headers[] = 'Content-Type: application/json';
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $body,
                'timeout' => 10,
                'ignore_errors' => true,
            ],
        ]);

        $url = $this->baseUrl . $path;
        $raw = @file_get_contents($url, false, $context);
        $status = $this->statusCode($http_response_header ?? []);
        if ($raw === false || $status < 200 || $status >= 300) {
            throw new \RuntimeException('Home Assistant request failed with HTTP ' . $status);
        }

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Home Assistant returned invalid JSON');
        }
        return $decoded;
    }

    private function statusCode(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/', (string) $header, $matches) === 1) {
                return (int) $matches[1];
            }
        }
        return 0;
    }
}
