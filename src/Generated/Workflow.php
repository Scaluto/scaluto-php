<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
class Workflow
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $templateId,
        public readonly string $templateName,
        public readonly string $format,
        public readonly int $width,
        public readonly int $height,
        public readonly string $trigger,
        public readonly bool $enabled,
        public readonly string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            name: $data['name'] ?? null,
            templateId: $data['template_id'] ?? null,
            templateName: $data['template_name'] ?? null,
            format: $data['format'] ?? null,
            width: $data['width'] ?? null,
            height: $data['height'] ?? null,
            trigger: $data['trigger'] ?? null,
            enabled: $data['enabled'] ?? null,
            createdAt: $data['created_at'] ?? null,
        );
    }

    public function triggerEnum(): ?Enum\WorkflowTrigger
    {
        return Enum\WorkflowTrigger::tryFrom($this->trigger ?? '');
    }
}
