<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class DocumentOutputs
{
    public function __construct(
        public readonly ?string $pdfUrl,
        public readonly array $images,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            pdfUrl: $data['pdf_url'] ?? null,
            images: $data['images'] ?? null,
        );
    }
}
