<?php

declare(strict_types=1);

namespace Scaluto\Tests\Resources;

use PHPUnit\Framework\TestCase;
use Scaluto\Tests\Helpers\TestClient;

final class WebhooksTest extends TestCase
{
    private function sampleEndpoint(?string $secret = null): array
    {
        return [
            'id' => 'we_1',
            'object' => 'webhook_endpoint',
            'url' => 'https://example.com/hooks/scaluto',
            'events' => ['render.completed', 'workflow.*'],
            'template_id' => null,
            'description' => 'Production',
            'status' => 'active',
            'secret' => $secret,
            'created_at' => '2026-11-01T00:00:00Z',
        ];
    }

    public function testCreateReturnsTheSecretOnlyWhenActuallyCreated(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleEndpoint('whsec_abc123'));

        $endpoint = $client->webhooks->create(['url' => 'https://example.com/hooks/scaluto', 'events' => ['render.completed']]);

        self::assertSame('whsec_abc123', $endpoint->secret);
    }

    public function testCreateAgainstAnExistingUrlReturns200WithNoSecret(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleEndpoint(null));

        $endpoint = $client->webhooks->create(['url' => 'https://example.com/hooks/scaluto', 'events' => ['render.completed']]);

        self::assertNull($endpoint->secret);
    }

    public function testListReturnsAPlainArrayNotAPage(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [$this->sampleEndpoint()], 'has_more' => false, 'next_cursor' => null]);

        $endpoints = $client->webhooks->list();

        self::assertIsArray($endpoints);
        self::assertCount(1, $endpoints);
        self::assertSame('we_1', $endpoints[0]->id);
    }

    public function testUpdateSendsOnlyTheGivenFields(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleEndpoint());

        $client->webhooks->update('we_1', ['status' => 'disabled']);

        self::assertSame(['status' => 'disabled'], json_decode($transport->lastCall()['body'], true));
    }

    public function testDeleteIsIdempotentAndReturnsDeletedTrue(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['id' => 'we_1', 'object' => 'webhook_endpoint', 'deleted' => true]);

        $result = $client->webhooks->delete('we_1');

        self::assertTrue($result['deleted']);
    }

    public function testRotateSecretReturnsTheNewSecretOnce(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleEndpoint('whsec_new456'));

        $endpoint = $client->webhooks->rotateSecret('we_1');

        self::assertSame('whsec_new456', $endpoint->secret);
        self::assertSame('https://api.scaluto.test/v1/webhooks/we_1/rotate-secret', $transport->lastCall()['url']);
    }

    public function testTestSendsAPingAndChecksOkRatherThanJustTheStatusCode(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, ['ok' => false, 'status_code' => 500, 'message' => 'Endpoint returned 500']);

        $result = $client->webhooks->test('we_1');

        self::assertFalse($result['ok']);
        self::assertSame(500, $result['status_code']);
    }

    public function testDeliveriesListsAndRedelivers(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, [
            'object' => 'list',
            'data' => [[
                'id' => 'del_1', 'object' => 'webhook_delivery', 'event_id' => 'evt_1', 'event_type' => 'render.completed',
                'status' => 'failed', 'attempts' => 3, 'http_status' => 500, 'error' => 'timeout',
                'created_at' => '2026-11-01T00:00:00Z', 'started_at' => '2026-11-01T00:00:01Z', 'finished_at' => '2026-11-01T00:00:02Z',
            ]],
            'has_more' => false,
            'next_cursor' => null,
        ]);

        $page = $client->webhooks->deliveries->list('we_1');
        self::assertSame('del_1', $page->getItems()[0]->id);
        self::assertSame('failed', $page->getItems()[0]->status);

        $transport->enqueueJson(200, [
            'id' => 'del_2', 'object' => 'webhook_delivery', 'event_id' => 'evt_1', 'event_type' => 'render.completed',
            'status' => 'queued', 'attempts' => 0, 'http_status' => null, 'error' => null,
            'created_at' => '2026-11-01T00:00:05Z', 'started_at' => null, 'finished_at' => null,
        ]);
        $redelivered = $client->webhooks->deliveries->redeliver('we_1', 'del_1');
        self::assertSame('del_2', $redelivered->id);
        self::assertSame('https://api.scaluto.test/v1/webhooks/we_1/deliveries/del_1/redeliver', $transport->lastCall()['url']);
    }

    public function testWebhookLimitConflictMapsToConflictException(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(409, ['error' => ['code' => 'webhook_limit', 'message' => 'Endpoint cap reached.']]);

        $this->expectException(\Scaluto\Exception\ConflictException::class);
        $client->webhooks->create(['url' => 'https://example.com/hooks', 'events' => ['*']]);
    }
}
