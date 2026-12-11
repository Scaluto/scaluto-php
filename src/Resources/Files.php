<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\RequestOptions;

/** `GET /v1/files/{id}/{signature}` — the public link a render's `url` field already points at. Needs no API key. */
final class Files extends AbstractResource
{
    /**
     * Fetches the bytes behind a render's signed `url`. Most integrations
     * never call this directly and just use `render.url` as-is (in an
     * `<img>` tag, stored, emailed) — reach for this only when the bytes
     * themselves are needed, e.g. to re-upload them elsewhere.
     *
     * @return array{content: string, content_type: ?string}
     */
    public function retrieve(string $id, string $signature, array|RequestOptions $options = []): array
    {
        $response = $this->http->requestBinary('GET', '/files/' . rawurlencode($id) . '/' . rawurlencode($signature), $options);

        return ['content' => $response->body, 'content_type' => $response->header('content-type')];
    }
}
