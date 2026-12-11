<?php

declare(strict_types=1);

namespace Scaluto\Tests\Resources;

use PHPUnit\Framework\TestCase;
use Scaluto\Exception\TimeoutException;
use Scaluto\Generated\Render;
use Scaluto\RequestOptions;
use Scaluto\Tests\Helpers\TestClient;

final class RendersTest extends TestCase
{
    private function sampleRender(string $status = 'completed', array $overrides = []): array
    {
        return array_merge([
            'id' => 'rnd_1',
            'object' => 'render',
            'status' => $status,
            'output' => ['format' => 'png', 'width' => 1200, 'height' => 630, 'mode' => 'sync', 'webhook_url' => null],
            'url' => $status === 'completed' ? 'https://api.scaluto.test/v1/files/rnd_1/sig' : null,
            'expires_at' => null,
            'credits_used' => $status === 'completed' ? 1 : 0,
            'credits_remaining' => $status === 'completed' ? 99 : null,
            'ignored_modifications' => [],
            'error' => $status === 'failed' ? ['code' => 'render_failed', 'message' => 'Boom'] : null,
            'metadata' => ['order_id' => '8841'],
            'external_id' => 'order-8841',
            'created_at' => '2026-11-19T10:21:00Z',
            'completed_at' => $status === 'processing' ? null : '2026-11-19T10:21:02Z',
        ], $overrides);
    }

    public function testCreateReturnsAFullyTypedRender(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleRender());

        $render = $client->renders->create(['template_id' => 12]);

        self::assertInstanceOf(Render::class, $render);
        self::assertSame('rnd_1', $render->id);
        self::assertSame('completed', $render->status);
        self::assertSame('https://api.scaluto.test/v1/files/rnd_1/sig', $render->url);
        self::assertSame(1, $render->creditsUsed);
        self::assertSame(['order_id' => '8841'], $render->metadata);
        self::assertTrue($render->isTerminal());
        self::assertSame('POST', $transport->lastCall()['method']);
        self::assertSame('https://api.scaluto.test/v1/renders', $transport->lastCall()['url']);
    }

    public function testCreateSendsTheIdempotencyKeyHeaderWhenGiven(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleRender());

        $client->renders->create(['template_id' => 12], new RequestOptions(idempotencyKey: 'key-abc'));

        self::assertSame('key-abc', $transport->lastCall()['headers']['Idempotency-Key']);
    }

    public function testCreateAcceptsPlainArrayOptionsToo(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleRender());

        $client->renders->create(['template_id' => 12], ['idempotency_key' => 'key-xyz']);

        self::assertSame('key-xyz', $transport->lastCall()['headers']['Idempotency-Key']);
    }

    public function testRetrieveParsesTheRenderObject(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleRender(status: 'failed'));

        $render = $client->renders->retrieve('rnd_1');

        self::assertSame('failed', $render->status);
        self::assertSame('render_failed', $render->error['code']);
        self::assertTrue($render->isTerminal());
        self::assertSame('GET', $transport->lastCall()['method']);
        self::assertSame('https://api.scaluto.test/v1/renders/rnd_1', $transport->lastCall()['url']);
    }

    public function testCreateAndPollReturnsImmediatelyWhenTheSyncResponseIsAlreadyTerminal(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(201, $this->sampleRender());

        $render = $client->renders->createAndPoll(['template_id' => 12]);

        self::assertSame('completed', $render->status);
        self::assertSame(1, $transport->callCount(), 'A terminal create response must not trigger any polling GET.');
    }

    public function testCreateAndPollPollsUntilTheRenderCompletes(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(202, $this->sampleRender(status: 'processing'));
        $transport->enqueueJson(200, $this->sampleRender(status: 'processing'));
        $transport->enqueueJson(200, $this->sampleRender(status: 'completed'));

        $render = $client->renders->createAndPoll(['template_id' => 12], pollOptions: ['interval_ms' => 1]);

        self::assertSame('completed', $render->status);
        self::assertSame(3, $transport->callCount());
    }

    public function testPollStopsOnAFailedRenderRatherThanContinuingToPoll(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, $this->sampleRender(status: 'processing'));
        $transport->enqueueJson(200, $this->sampleRender(status: 'failed'));

        $render = $client->renders->poll('rnd_1', pollOptions: ['interval_ms' => 1]);

        self::assertSame('failed', $render->status);
        self::assertSame(2, $transport->callCount());
    }

    public function testPollTimesOutWhenTheRenderNeverReachesATerminalState(): void
    {
        [$client, $transport] = TestClient::create();
        for ($i = 0; $i < 50; $i++) {
            $transport->enqueueJson(200, $this->sampleRender(status: 'processing'));
        }

        $this->expectException(TimeoutException::class);
        $client->renders->poll('rnd_1', pollOptions: ['interval_ms' => 1, 'timeout_ms' => 5]);
    }

    public function testListReturnsAPageThatCanAutoPaginate(): void
    {
        [$client, $transport] = TestClient::create();
        $transport->enqueueJson(200, [
            'object' => 'list',
            'data' => [$this->sampleRender()],
            'has_more' => true,
            'next_cursor' => 'cursor_1',
        ]);
        $transport->enqueueJson(200, [
            'object' => 'list',
            'data' => [$this->sampleRender(overrides: ['id' => 'rnd_2'])],
            'has_more' => false,
            'next_cursor' => null,
        ]);

        $page = $client->renders->list(['limit' => 1]);
        self::assertCount(1, $page);
        self::assertTrue($page->hasMore());

        $ids = [];
        foreach ($page->items() as $render) {
            $ids[] = $render->id;
        }

        self::assertSame(['rnd_1', 'rnd_2'], $ids);
        self::assertStringContainsString('limit=1', $transport->calls[0]['url']);
        self::assertStringContainsString('starting_after=cursor_1', $transport->calls[1]['url']);
    }
}
