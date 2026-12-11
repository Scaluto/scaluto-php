<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Me
{
    public function __construct(
        public readonly array $workspace,
        public readonly ?array $key,
        public readonly ?array $scopes,
        public readonly ?array $permissions,
        public readonly string $plan,
        public readonly int $creditsRemaining,
        public readonly string $creditsRenewAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            workspace: $data['workspace'] ?? null,
            key: $data['key'] ?? null,
            scopes: $data['scopes'] ?? null,
            permissions: $data['permissions'] ?? null,
            plan: $data['plan'] ?? null,
            creditsRemaining: $data['credits_remaining'] ?? null,
            creditsRenewAt: $data['credits_renew_at'] ?? null,
        );
    }

    public function isApiKeyCaller(): bool
    {
        return $this->key !== null;
    }
}
