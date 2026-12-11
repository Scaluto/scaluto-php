<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Do not hand-edit — see the note at the top of that script.
 */
final class Plan
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $monthlyCredits,
        public readonly int $creditsRemaining,
        public readonly string $renewsAt,
        public readonly ?string $paidThrough,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'] ?? null,
            name: $data['name'] ?? null,
            monthlyCredits: $data['monthly_credits'] ?? null,
            creditsRemaining: $data['credits_remaining'] ?? null,
            renewsAt: $data['renews_at'] ?? null,
            paidThrough: $data['paid_through'] ?? null,
        );
    }
}
