<?php

declare(strict_types=1);

namespace Scaluto;

/**
 * Per-call overrides accepted by every resource method, as the trailing
 * `array|RequestOptions $options` (or `array|self $options`) argument.
 *
 * Any method may be called with a plain array instead of this class —
 * `['timeout_ms' => 5000]` is equivalent to `new RequestOptions(timeoutMs: 5000)`
 * — {@see RequestOptions::resolve()} accepts either.
 */
final class RequestOptions
{
    public function __construct(
        /**
         * Sent as `Idempotency-Key`. Only pass this for the creating POSTs the
         * API documents support (see docs/api.md#idempotency-keys) — nothing
         * in the transport checks which operation you're calling.
         */
        public readonly ?string $idempotencyKey = null,
        /** Overrides the client's default timeout for this call only, in milliseconds. */
        public readonly ?int $timeoutMs = null,
        /** Overrides the client's default automatic-retry count for this call only. */
        public readonly ?int $maxRetries = null,
        /** Extra headers sent on this call only, merged over the client's defaults. */
        public readonly array $headers = [],
    ) {
    }

    /** @param array<string, mixed>|self $options */
    public static function resolve(array|self $options): self
    {
        if ($options instanceof self) {
            return $options;
        }

        return new self(
            idempotencyKey: $options['idempotency_key'] ?? $options['idempotencyKey'] ?? null,
            timeoutMs: $options['timeout_ms'] ?? $options['timeoutMs'] ?? null,
            maxRetries: $options['max_retries'] ?? $options['maxRetries'] ?? null,
            headers: $options['headers'] ?? [],
        );
    }
}
