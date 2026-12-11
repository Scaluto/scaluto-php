<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Font
{
    public function __construct(
        public readonly string $family,
        public readonly string $category,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            family: $data['family'] ?? null,
            category: $data['category'] ?? null,
        );
    }
}
