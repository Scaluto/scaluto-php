<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class UsageDay
{
    public function __construct(
        public readonly string $day,
        public readonly int $images,
        public readonly int $credits,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            day: $data['day'] ?? null,
            images: $data['images'] ?? null,
            credits: $data['credits'] ?? null,
        );
    }
}
