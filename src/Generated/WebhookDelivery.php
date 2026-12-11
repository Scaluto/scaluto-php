<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class WebhookDelivery
{
    public function __construct(
        public readonly string $id,
        public readonly string $eventId,
        public readonly string $eventType,
        public readonly string $status,
        public readonly int $attempts,
        public readonly ?int $httpStatus,
        public readonly ?string $error,
        public readonly string $createdAt,
        public readonly ?string $startedAt,
        public readonly ?string $finishedAt,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            eventId: $data['event_id'] ?? null,
            eventType: $data['event_type'] ?? null,
            status: $data['status'] ?? null,
            attempts: $data['attempts'] ?? null,
            httpStatus: $data['http_status'] ?? null,
            error: $data['error'] ?? null,
            createdAt: $data['created_at'] ?? null,
            startedAt: $data['started_at'] ?? null,
            finishedAt: $data['finished_at'] ?? null,
        );
    }

    public function statusEnum(): ?Enum\WebhookDeliveryStatus
    {
        return Enum\WebhookDeliveryStatus::tryFrom($this->status ?? '');
    }
}
