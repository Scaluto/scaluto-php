<?php

declare(strict_types=1);

namespace Scaluto\Generated;

/**
 * Generated from openapi/openapi.json by scripts/generate-types.php.
 * Review before committing — see the note at the top of that script.
 */
final class ErrorObject
{
    public function __construct(
        public readonly string $code,
        public readonly string $message,
        public readonly ?string $param,
        public readonly ?string $requestId,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            code: $data['code'] ?? null,
            message: $data['message'] ?? null,
            param: $data['param'] ?? null,
            requestId: $data['request_id'] ?? null,
        );
    }
}
