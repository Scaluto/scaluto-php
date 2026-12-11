<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Generated\WebhookEndpoint;
use Scaluto\Http\HttpClient;
use Scaluto\RequestOptions;

/**
 * `Webhooks` tag: `/v1/webhooks` (docs/api.md#webhook-endpoint-object) — a
 * separate subscription mechanism from a render's own `output.webhook_url`
 * or a workflow's `destination_webhook_url`. These fire for anything in the
 * event catalog, across the whole workspace.
 */
final class Webhooks extends AbstractResource
{
    public readonly WebhookDeliveries $deliveries;

    public function __construct(HttpClient $http)
    {
        parent::__construct($http);
        $this->deliveries = new WebhookDeliveries($http);
    }

    /**
     * Subscribes a webhook endpoint. Uniqueness key is `(workspace, url)`: a
     * retry with the same `url` returns the existing endpoint with `200`,
     * its `events` untouched, rather than creating a duplicate — so this is
     * safe to call again without an idempotency key (the API doesn't
     * document one for this endpoint).
     *
     * `secret` (`whsec_...`) is present on the response only when this call
     * actually created the endpoint — store it immediately; it is not shown
     * again until {@see rotateSecret()}.
     *
     * @param array{url: string, events: list<string>, template_id?: ?string, description?: string} $params
     */
    public function create(array $params, array|RequestOptions $options = []): WebhookEndpoint
    {
        $result = $this->http->request('POST', '/webhooks', jsonBody: $params, options: $options);

        return WebhookEndpoint::fromArray($result['data']);
    }

    /**
     * Lists webhook endpoints. The spec documents no pagination params for
     * this endpoint, so it returns every endpoint directly.
     *
     * @return list<WebhookEndpoint>
     */
    public function list(array|RequestOptions $options = []): array
    {
        $result = $this->http->request('GET', '/webhooks', options: $options);

        return array_map(WebhookEndpoint::fromArray(...), $result['data']['data'] ?? []);
    }

    /**
     * Changes a webhook endpoint's url, events, status or description.
     *
     * @param array{url?: string, events?: list<string>, status?: string, description?: string} $params
     */
    public function update(string $id, array $params, array|RequestOptions $options = []): WebhookEndpoint
    {
        $result = $this->http->request('PATCH', '/webhooks/' . rawurlencode($id), jsonBody: $params, options: $options);

        return WebhookEndpoint::fromArray($result['data']);
    }

    /**
     * Unsubscribes a webhook endpoint. Idempotent: deleting an already-gone id still answers `200`.
     *
     * @return array{id: string, object: string, deleted: bool}
     */
    public function delete(string $id, array|RequestOptions $options = []): array
    {
        $result = $this->http->request('DELETE', '/webhooks/' . rawurlencode($id), options: $options);

        return $result['data'];
    }

    /** Issues a new signing secret; the old one keeps signing for 24 hours. Returns the new secret once. */
    public function rotateSecret(string $id, array|RequestOptions $options = []): WebhookEndpoint
    {
        $result = $this->http->request('POST', '/webhooks/' . rawurlencode($id) . '/rotate-secret', options: $options);

        return WebhookEndpoint::fromArray($result['data']);
    }

    /**
     * Sends a sample `ping` event now, outside the queue. Check `ok`, not just the HTTP status.
     *
     * @return array{ok: bool, status_code?: int, message?: string}
     */
    public function test(string $id, array|RequestOptions $options = []): array
    {
        $result = $this->http->request('POST', '/webhooks/' . rawurlencode($id) . '/test', options: $options);

        return $result['data'];
    }
}
