<?php

declare(strict_types=1);

namespace Routina\Domain\Devices;

use Routina\Integrations\HomeAssistant\HomeAssistantClient;

final class DeviceService
{
    public function __construct(private readonly ?HomeAssistantClient $client = null) {}

    public function entities(): array
    {
        return array_map(static function (array $state): array {
            return [
                'entity_id' => $state['entity_id'] ?? '',
                'state' => $state['state'] ?? 'unknown',
                'friendly_name' => $state['attributes']['friendly_name'] ?? ($state['entity_id'] ?? ''),
                'domain' => explode('.', (string) ($state['entity_id'] ?? ''), 2)[0] ?? '',
            ];
        }, $this->states());
    }

    public function states(?string $domain = null): array
    {
        $states = $this->ha()->states();
        if ($domain === null || $domain === '') {
            return $states;
        }

        return array_values(array_filter($states, static function (array $state) use ($domain): bool {
            return str_starts_with((string) ($state['entity_id'] ?? ''), $domain . '.');
        }));
    }

    public function callService(string $domain, string $service, ?string $entityId = null, array $data = []): array
    {
        $this->assertServiceAllowed($domain, $service);
        return $this->ha()->callService($domain, $service, $entityId, $data);
    }

    public function announce(string $message, ?string $mediaPlayerEntityId = null, ?string $ttsEntityId = null): array
    {
        $message = trim($message);
        if ($message === '') {
            throw new \InvalidArgumentException('message is required');
        }

        $mediaPlayerEntityId ??= (string) getenv('ROUTINA_ANNOUNCEMENT_MEDIA_PLAYER');
        $ttsEntityId ??= (string) (getenv('ROUTINA_TTS_ENTITY') ?: 'tts.piper');
        if ($mediaPlayerEntityId === '') {
            throw new \InvalidArgumentException('announcement media player is not configured');
        }

        $this->assertServiceAllowed('tts', 'speak');
        return $this->ha()->callService('tts', 'speak', $ttsEntityId, [
            'media_player_entity_id' => $mediaPlayerEntityId,
            'message' => $message,
        ]);
    }

    private function assertServiceAllowed(string $domain, string $service): void
    {
        if (!$this->isServiceAllowed($domain, $service)) {
            throw new \RuntimeException('Home Assistant service is not allowlisted');
        }
    }

    private function isServiceAllowed(string $domain, string $service): bool
    {
        $configured = trim((string) getenv('ROUTINA_DEVICE_ALLOWED_SERVICES'));
        $allowed = $configured === ''
            ? ['light.turn_on', 'light.turn_off', 'switch.turn_on', 'switch.turn_off', 'climate.set_hvac_mode', 'media_player.volume_set', 'media_player.join', 'media_player.unjoin', 'tts.speak']
            : array_map('trim', explode(',', $configured));

        return in_array($domain . '.' . $service, $allowed, true);
    }

    private function ha(): HomeAssistantClient
    {
        return $this->client ?? HomeAssistantClient::fromEnvironment();
    }
}
