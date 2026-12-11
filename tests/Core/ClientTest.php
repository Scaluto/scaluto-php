<?php

declare(strict_types=1);

namespace Scaluto\Tests\Core;

use PHPUnit\Framework\TestCase;
use Scaluto\Client;
use Scaluto\Tests\Helpers\FakeTransport;

final class ClientTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('SCALUTO_API_KEY');
    }

    protected function tearDown(): void
    {
        putenv('SCALUTO_API_KEY');
    }

    public function testThrowsWhenNoApiKeyIsGivenOrConfigured(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing API key');

        new Client();
    }

    public function testFallsBackToTheEnvironmentVariable(): void
    {
        putenv('SCALUTO_API_KEY=scl_test_from_env');
        $transport = new FakeTransport();
        $transport->enqueueJson(200, ['object' => 'account', 'workspace' => ['id' => 'ws_1', 'name' => 'Acme'], 'key' => null, 'scopes' => null, 'permissions' => [], 'plan' => 'growth', 'credits_remaining' => 10, 'credits_renew_at' => '2026-12-01T00:00:00Z']);

        $client = new Client(transport: $transport);
        $client->account->me();

        self::assertSame('Bearer scl_test_from_env', $transport->lastCall()['headers']['Authorization']);
    }

    public function testExplicitApiKeyTakesPriorityOverTheEnvironmentVariable(): void
    {
        putenv('SCALUTO_API_KEY=scl_test_from_env');
        $transport = new FakeTransport();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [], 'has_more' => false, 'next_cursor' => null]);

        $client = new Client(apiKey: 'scl_test_explicit', transport: $transport);
        $client->templates->list();

        self::assertSame('Bearer scl_test_explicit', $transport->lastCall()['headers']['Authorization']);
    }

    public function testRejectsAnEmptyApiKeyJustLikeAMissingOne(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Client(apiKey: '');
    }

    public function testEveryResourceNamespaceIsWired(): void
    {
        $transport = new FakeTransport();
        $client = new Client(apiKey: 'scl_test_123', transport: $transport);

        self::assertInstanceOf(\Scaluto\Resources\Account::class, $client->account);
        self::assertInstanceOf(\Scaluto\Resources\Renders::class, $client->renders);
        self::assertInstanceOf(\Scaluto\Resources\Documents::class, $client->documents);
        self::assertInstanceOf(\Scaluto\Resources\Templates::class, $client->templates);
        self::assertInstanceOf(\Scaluto\Resources\TemplateVersions::class, $client->templates->versions);
        self::assertInstanceOf(\Scaluto\Resources\Assets::class, $client->assets);
        self::assertInstanceOf(\Scaluto\Resources\Workflows::class, $client->workflows);
        self::assertInstanceOf(\Scaluto\Resources\WorkflowRuns::class, $client->workflows->runs);
        self::assertInstanceOf(\Scaluto\Resources\BulkJobs::class, $client->bulkJobs);
        self::assertInstanceOf(\Scaluto\Resources\Connections::class, $client->connections);
        self::assertInstanceOf(\Scaluto\Resources\Projects::class, $client->projects);
        self::assertInstanceOf(\Scaluto\Resources\Folders::class, $client->folders);
        self::assertInstanceOf(\Scaluto\Resources\Fonts::class, $client->fonts);
        self::assertInstanceOf(\Scaluto\Resources\Events::class, $client->events);
        self::assertInstanceOf(\Scaluto\Resources\Webhooks::class, $client->webhooks);
        self::assertInstanceOf(\Scaluto\Resources\WebhookDeliveries::class, $client->webhooks->deliveries);
        self::assertInstanceOf(\Scaluto\Resources\Files::class, $client->files);
    }

    public function testTheApiKeyNeverLeaksIntoAnExceptionMessage(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(401, ['error' => ['code' => 'unauthorized', 'message' => 'Invalid API key.']]);
        $client = new Client(apiKey: 'scl_live_super_secret_value', transport: $transport);

        try {
            $client->account->me();
            self::fail('Expected an AuthenticationException.');
        } catch (\Scaluto\Exception\AuthenticationException $e) {
            self::assertStringNotContainsString('scl_live_super_secret_value', $e->getMessage());
            self::assertStringNotContainsString('scl_live_super_secret_value', (string) $e);
        }
    }

    public function testBaseUrlTrailingSlashIsNormalized(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [], 'has_more' => false, 'next_cursor' => null]);

        $client = new Client(apiKey: 'scl_test_123', baseUrl: 'https://api.scaluto.test/v1/', transport: $transport);
        $client->templates->list();

        self::assertSame('https://api.scaluto.test/v1/templates', $transport->lastCall()['url']);
    }
}
