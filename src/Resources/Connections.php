<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Connection;
use Scaluto\RequestOptions;

/**
 * `Connections` tag: `GET /v1/connections`, `POST /v1/connections/{id}/test`
 * (docs/api.md#connections). Read and test only — creating one needs a
 * browser to complete its OAuth flow, so that stays app-only.
 */
final class Connections extends AbstractResource
{
    /**
     * Lists connections. The spec documents no pagination params for this
     * endpoint, so it returns every connection directly rather than a
     * {@see \Scaluto\Pagination\Page}.
     *
     * @return list<Connection>
     */
    public function list(array|RequestOptions $options = []): array
    {
        $result = $this->http->request('GET', '/connections', options: $options);

        return array_map(Connection::fromArray(...), $result['data']['data'] ?? []);
    }

    /** Tests a connection against its service. Check `ok`, not just the HTTP status. */
    public function test(string $id, array|RequestOptions $options = []): array
    {
        $result = $this->http->request('POST', '/connections/' . rawurlencode($id) . '/test', options: $options);

        return $result['data'];
    }
}
