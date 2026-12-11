<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\Event;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `Events` tag: `/v1/events` (docs/api.md#events-and-webhook-endpoints) — raw events, not deliveries. Kept for 90 days. */
final class Events extends AbstractResource
{
    /** Retrieves an event. */
    public function retrieve(string $id, array|RequestOptions $options = []): Event
    {
        $result = $this->http->request('GET', '/events/' . rawurlencode($id), options: $options);

        return Event::fromArray($result['data']);
    }

    /**
     * Lists events. Needs `account:read`.
     *
     * @param array{limit?: int, starting_after?: string, type?: list<string>, created_after?: string, created_before?: string} $params
     * @return Page<Event>
     */
    public function list(array $params = [], array|RequestOptions $options = []): Page
    {
        $fetch = fn (array $query): array => $this->http->request('GET', '/events', query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, Event::fromArray(...), $params);
    }
}
