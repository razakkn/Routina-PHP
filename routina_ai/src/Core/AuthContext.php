<?php

declare(strict_types=1);

namespace Routina\Core;

final class AuthContext
{
    public function __construct(
        public readonly string $subject,
        public readonly string $householdId,
        public readonly array $scopes = [],
    ) {}

    public function allows(string $scope): bool
    {
        return in_array('*', $this->scopes, true) || in_array($scope, $this->scopes, true);
    }
}
