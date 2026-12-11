<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class WebhookEndpoint
{
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly array $events,
        public readonly ?string $templateId,
        public readonly string $description,
        public readonly string $status,
        public readonly ?string $secret,
        public readonly string $createdAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            url: $data['url'] ?? null,
            events: $data['events'] ?? null,
            templateId: $data['template_id'] ?? null,
            description: $data['description'] ?? null,
            status: $data['status'] ?? null,
            secret: $data['secret'] ?? null,
            createdAt: $data['created_at'] ?? null,
        );
    }

    public function statusEnum(): ?Enum\WebhookEndpointStatus
    {
        return Enum\WebhookEndpointStatus::tryFrom($this->status ?? '');
    }
}
