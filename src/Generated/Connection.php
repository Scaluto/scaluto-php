<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Connection
{
    public function __construct(
        public readonly string $id,
        public readonly string $provider,
        public readonly string $label,
        public readonly string $account,
        public readonly string $status,
        public readonly ?string $lastError,
        public readonly ?string $expiresAt,
        public readonly bool $shared,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            provider: $data['provider'] ?? null,
            label: $data['label'] ?? null,
            account: $data['account'] ?? null,
            status: $data['status'] ?? null,
            lastError: $data['last_error'] ?? null,
            expiresAt: $data['expires_at'] ?? null,
            shared: $data['shared'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }
}
