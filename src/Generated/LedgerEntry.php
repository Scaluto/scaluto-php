<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class LedgerEntry
{
    public function __construct(
        public readonly string $id,
        public readonly int $delta,
        public readonly string $pool,
        public readonly string $reason,
        public readonly string $refType,
        public readonly string $refId,
        public readonly string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            delta: $data['delta'] ?? null,
            pool: $data['pool'] ?? null,
            reason: $data['reason'] ?? null,
            refType: $data['ref_type'] ?? null,
            refId: $data['ref_id'] ?? null,
            createdAt: $data['created_at'] ?? null,
        );
    }

    public function poolEnum(): ?Enum\CreditPool
    {
        return Enum\CreditPool::tryFrom($this->pool ?? '');
    }
}
