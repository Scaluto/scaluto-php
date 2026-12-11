<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class TemplateDraft
{
    public function __construct(
        public readonly string $name,
        public readonly array $doc,
        public readonly int $width,
        public readonly int $height,
        public readonly int $creditsUsed,
        public readonly int $creditsRemaining,
        public readonly string $model,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            doc: $data['doc'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            creditsUsed: $data['credits_used'] ?? null,
            creditsRemaining: $data['credits_remaining'] ?? null,
            model: $data['model'] ?? null,
        );
    }
}
