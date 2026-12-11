<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Font;
use Scaluto\RequestOptions;

/** `GET /v1/fonts` (docs/api.md#fonts) — every font family a template's `font_family` modification may use. */
final class Fonts extends AbstractResource
{
    /**
     * Lists fonts. Not paginated — the spec documents no pagination params
     * for this endpoint, so it returns every font directly.
     *
     * @return list<Font>
     */
    public function list(array|RequestOptions $options = []): array
    {
        $result = $this->http->request('GET', '/fonts', options: $options);

        return array_map(Font::fromArray(...), $result['data']['data'] ?? []);
    }
}
