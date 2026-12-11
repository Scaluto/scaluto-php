<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class RenderOutput
{
    public function __construct(
        public readonly string $format,
        public readonly int $width,
        public readonly int $height,
        public readonly string $mode,
        public readonly ?string $webhookUrl,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            format: $data['format'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            mode: $data['mode'] ?? null,
            webhookUrl: $data['webhook_url'] ?? null,
        );
    }

    public function modeEnum(): ?Enum\OutputMode
    {
        return Enum\OutputMode::tryFrom($this->mode ?? '');
    }
}
