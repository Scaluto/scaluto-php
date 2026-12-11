<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\WebhookDelivery;
use Scaluto\Pagination\Page;
use Scaluto\Pagination\Paginator;
use Scaluto\RequestOptions;

/** `/v1/webhooks/{id}/deliveries`, exposed as `$client->webhooks->deliveries`. */
final class WebhookDeliveries extends AbstractResource
{
    /**
     * A webhook endpoint's delivery log. Kept 14 days.
     *
     * @param array{limit?: int, starting_after?: string} $params
     * @return Page<WebhookDelivery>
     */
    public function list(string $webhookId, array $params = [], array|RequestOptions $options = []): Page
    {
        $path = '/webhooks/' . rawurlencode($webhookId) . '/deliveries';
        $fetch = fn (array $query): array => $this->http->request('GET', $path, query: $query, options: $options)['data'];

        return Paginator::paginate($fetch, WebhookDelivery::fromArray(...), $params);
    }

    /** Sends the same event again, as a new delivery. */
    public function redeliver(string $webhookId, string $deliveryId, array|RequestOptions $options = []): WebhookDelivery
    {
        $path = '/webhooks/' . rawurlencode($webhookId) . '/deliveries/' . rawurlencode($deliveryId) . '/redeliver';
        $result = $this->http->request('POST', $path, options: $options);

        return WebhookDelivery::fromArray($result['data']);
    }
}
