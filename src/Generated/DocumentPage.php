<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class DocumentPage
{
    public function __construct(
        public readonly string $id,
        public readonly int $position,
        public readonly string $status,
        public readonly ?string $imageUrl,
        public readonly ?string $error,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            position: $data['position'] ?? null,
            status: $data['status'] ?? null,
            imageUrl: $data['image_url'] ?? null,
            error: $data['error'] ?? null,
        );
    }

    public function statusEnum(): ?Enum\DocumentPageStatus
    {
        return Enum\DocumentPageStatus::tryFrom($this->status ?? '');
    }
}
