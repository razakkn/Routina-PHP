<?php

declare(strict_types=1);

namespace Routina\Core;

final class JsonResponse
{
    public function __construct(private readonly array $payload, private readonly int $status = 200) {}

    public static function ok(array $payload): self
    {
        return new self($payload);
    }

    public function send(): never
    {
        http_response_code($this->status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
}
