<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Render
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly RenderOutput $output,
        public readonly ?string $url,
        public readonly ?string $expiresAt,
        public readonly int $creditsUsed,
        public readonly ?int $creditsRemaining,
        public readonly array $ignoredModifications,
        public readonly ?array $error,
        public readonly array $metadata,
        public readonly ?string $externalId,
        public readonly string $createdAt,
        public readonly ?string $completedAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            status: $data['status'] ?? null,
            output: RenderOutput::fromArray($data['output'] ?? []),
            url: $data['url'] ?? null,
            expiresAt: $data['expires_at'] ?? null,
            creditsUsed: $data['credits_used'] ?? null,
            creditsRemaining: $data['credits_remaining'] ?? null,
            ignoredModifications: $data['ignored_modifications'] ?? null,
            error: $data['error'] ?? null,
            metadata: $data['metadata'] ?? null,
            externalId: $data['external_id'] ?? null,
            createdAt: $data['created_at'] ?? null,
            completedAt: $data['completed_at'] ?? null,
        );
    }

    public function statusEnum(): ?Enum\RenderStatus
    {
        return Enum\RenderStatus::tryFrom($this->status ?? '');
    }

    public function isTerminal(): bool
    {
        return \in_array($this->status, ['completed', 'failed'], true);
    }
}
