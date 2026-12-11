<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Document
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly array $pages,
        public readonly DocumentOutputs $outputs,
        public readonly int $creditsUsed,
        public readonly array $metadata,
        public readonly ?string $externalId,
        public readonly ?array $error,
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
            pages: array_map(DocumentPage::fromArray(...), $data['pages'] ?? []),
            outputs: DocumentOutputs::fromArray($data['outputs'] ?? []),
            creditsUsed: $data['credits_used'] ?? null,
            metadata: $data['metadata'] ?? null,
            externalId: $data['external_id'] ?? null,
            error: $data['error'] ?? null,
            createdAt: $data['created_at'] ?? null,
            completedAt: $data['completed_at'] ?? null,
        );
    }

    public function statusEnum(): ?Enum\DocumentStatus
    {
        return Enum\DocumentStatus::tryFrom($this->status ?? '');
    }

    public function isTerminal(): bool
    {
        return \in_array($this->status, ['succeeded', 'partial', 'failed'], true);
    }
}
