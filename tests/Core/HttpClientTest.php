<?php

declare(strict_types=1);

namespace Scaluto\Tests\Core;

use PHPUnit\Framework\TestCase;
use Scaluto\Exception\AuthenticationException;
use Scaluto\Exception\ConnectionException;
use Scaluto\Exception\RateLimitException;
use Scaluto\Exception\TimeoutException;
use Scaluto\Http\HttpClient;
use Scaluto\Http\HttpResponse;
use Scaluto\RequestOptions;
use Scaluto\Tests\Helpers\FakeTransport;

final class HttpClientTest extends TestCase
{
    private function noopSleeper(): \Closure
    {
        return static function (int $ms): void {
        };
    }

    private function client(FakeTransport $transport, int $maxRetries = 2): HttpClient
    {
        return new HttpClient(
            apiKey: 'scl_test_abc',
            baseUrl: 'https://api.scaluto.test/v1',
            timeoutMs: 5_000,
            maxRetries: $maxRetries,
            transport: $transport,
            sleeper: $this->noopSleeper(),
        );
    }

    public function testSendsBearerAuthorizationAcceptAndUserAgentHeaders(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(200, ['object' => 'account']);

        $this->client($transport)->request('GET', '/me');

        $headers = $transport->lastCall()['headers'];
        self::assertSame('Bearer scl_test_abc', $headers['Authorization']);
        self::assertSame('application/json', $headers['Accept']);
        self::assertStringStartsWith('scaluto-php/', $headers['User-Agent']);
    }

    public function testJsonRequestBodyIsSerializedAndContentTypeSet(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(201, ['id' => 'rnd_1']);

        $this->client($transport)->request('POST', '/renders', jsonBody: ['template_id' => 12]);

        $call = $transport->lastCall();
        self::assertSame('application/json', $call['headers']['Content-Type']);
        self::assertSame(['template_id' => 12], json_decode($call['body'], true));
    }

    public function testQueryParametersAreAppendedIncludingRepeatedArrayValues(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(200, ['object' => 'list', 'data' => [], 'has_more' => false, 'next_cursor' => null]);

        $this->client($transport)->request('GET', '/events', query: ['type' => ['render.completed', 'render.failed'], 'limit' => 10, 'skip_me' => null]);

        $url = $transport->lastCall()['url'];
        self::assertStringContainsString('type=render.completed', $url);
        self::assertStringContainsString('type=render.failed', $url);
        self::assertStringContainsString('limit=10', $url);
        self::assertStringNotContainsString('skip_me', $url);
    }

    public function testIdempotencyKeyHeaderIsSentWhenGiven(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(201, ['id' => 'rnd_1']);

        $this->client($transport)->request('POST', '/renders', jsonBody: ['template_id' => 1], options: new RequestOptions(idempotencyKey: 'my-key-123'));

        self::assertSame('my-key-123', $transport->lastCall()['headers']['Idempotency-Key']);
    }

    public function testIdempotencyKeyHeaderIsAbsentByDefault(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(201, ['id' => 'rnd_1']);

        $this->client($transport)->request('POST', '/renders', jsonBody: ['template_id' => 1]);

        self::assertArrayNotHasKey('Idempotency-Key', $transport->lastCall()['headers']);
    }

    public function testResponseBodyIsJsonDecodedIntoAnArray(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(200, ['id' => 'rnd_1', 'status' => 'completed']);

        $result = $this->client($transport)->request('GET', '/renders/rnd_1');

        self::assertSame(['id' => 'rnd_1', 'status' => 'completed'], $result['data']);
    }

    public function testEmptyBodyResponseDecodesToNull(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueEmpty(204);

        $result = $this->client($transport)->request('DELETE', '/templates/tpl_1');

        self::assertNull($result['data']);
    }

    public function testErrorResponseThrowsTheMatchingExceptionWithParsedFields(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(401, ['error' => ['code' => 'unauthorized', 'message' => 'Invalid API key.', 'param' => null, 'request_id' => 'req_1']]);

        try {
            $this->client($transport)->request('GET', '/me');
            self::fail('Expected an AuthenticationException.');
        } catch (AuthenticationException $e) {
            self::assertSame(401, $e->getStatus());
            self::assertSame('unauthorized', $e->getScalutoCode());
            self::assertSame('req_1', $e->getRequestId());
            self::assertSame('Invalid API key.', $e->getMessage());
        }
    }

    public function testGetRequestsAreRetriedOnA429AndEventuallySucceed(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(429, ['error' => ['code' => 'rate_limited', 'message' => 'Slow down.']], ['retry-after' => '0']);
        $transport->enqueueJson(200, ['id' => 'rnd_1']);

        $result = $this->client($transport)->request('GET', '/renders/rnd_1');

        self::assertSame(2, $transport->callCount());
        self::assertSame(['id' => 'rnd_1'], $result['data']);
    }

    public function testGetRequestsStopRetryingAfterMaxRetriesAndThrow(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(500, ['error' => ['code' => 'internal_error', 'message' => 'Boom.']]);
        $transport->enqueueJson(500, ['error' => ['code' => 'internal_error', 'message' => 'Boom.']]);
        $transport->enqueueJson(500, ['error' => ['code' => 'internal_error', 'message' => 'Boom.']]);

        $this->expectException(\Scaluto\Exception\ServerException::class);
        $this->client($transport, maxRetries: 2)->request('GET', '/renders/rnd_1');
    }

    public function testPostWithoutIdempotencyKeyIsNeverRetriedOnA500(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(500, ['error' => ['code' => 'internal_error', 'message' => 'Boom.']]);

        try {
            $this->client($transport)->request('POST', '/renders', jsonBody: ['template_id' => 1]);
            self::fail('Expected a ServerException.');
        } catch (\Scaluto\Exception\ServerException) {
            self::assertSame(1, $transport->callCount(), 'An unsafe write must never be retried automatically.');
        }
    }

    public function testPostWithIdempotencyKeyIsRetriedOnA500(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(500, ['error' => ['code' => 'internal_error', 'message' => 'Boom.']]);
        $transport->enqueueJson(201, ['id' => 'rnd_1']);

        $result = $this->client($transport)->request(
            'POST',
            '/renders',
            jsonBody: ['template_id' => 1],
            options: new RequestOptions(idempotencyKey: 'key-1'),
        );

        self::assertSame(2, $transport->callCount());
        self::assertSame(['id' => 'rnd_1'], $result['data']);
    }

    public function testRateLimitExceptionCarriesRetryAfter(): void
    {
        $transport = new FakeTransport();
        $transport->enqueueJson(429, ['error' => ['code' => 'rate_limited', 'message' => 'Slow down.']], ['retry-after' => '12']);

        try {
            $this->client($transport, maxRetries: 0)->request('POST', '/renders', jsonBody: ['template_id' => 1]);
            self::fail('Expected a RateLimitException.');
        } catch (RateLimitException $e) {
            self::assertSame(12, $e->getRetryAfter());
        }
    }

    public function testANetworkFailureBecomesAConnectionException(): void
    {
        $transport = new FakeTransport();
        $transport->enqueue(new ConnectionException('Connection error: Could not resolve host'));

        $this->expectException(ConnectionException::class);
        $this->client($transport, maxRetries: 0)->request('GET', '/me');
    }

    public function testATimeoutBecomesATimeoutException(): void
    {
        $transport = new FakeTransport();
        $transport->enqueue(new TimeoutException('Request timed out after 5000ms'));

        $this->expectException(TimeoutException::class);
        $this->client($transport, maxRetries: 0)->request('GET', '/me');
    }

    public function testANetworkFailureOnAGetIsRetried(): void
    {
        $transport = new FakeTransport();
        $transport->enqueue(new ConnectionException('Temporary DNS failure'));
        $transport->enqueueJson(200, ['object' => 'account']);

        $result = $this->client($transport)->request('GET', '/me');

        self::assertSame(2, $transport->callCount());
        self::assertSame(['object' => 'account'], $result['data']);
    }

    public function testAuthorizationHeaderIsDroppedOnACrossOriginRedirect(): void
    {
        $transport = new FakeTransport();
        $transport->enqueue(new HttpResponse(302, ['location' => 'https://files.other-host.test/rnd_1.png'], ''));
        $transport->enqueueEmpty(200, ['content-type' => 'image/png']);

        $this->client($transport)->requestBinary('GET', '/files/rnd_1/sig');

        self::assertCount(2, $transport->calls);
        self::assertArrayHasKey('Authorization', $transport->calls[0]['headers']);
        self::assertArrayNotHasKey('Authorization', $transport->calls[1]['headers']);
        self::assertSame('https://files.other-host.test/rnd_1.png', $transport->calls[1]['url']);
    }

    public function testAuthorizationHeaderIsKeptOnASameOriginRedirect(): void
    {
        $transport = new FakeTransport();
        $transport->enqueue(new HttpResponse(302, ['location' => 'https://api.scaluto.test/v1/files/rnd_1/other-sig'], ''));
        $transport->enqueueEmpty(200, ['content-type' => 'image/png']);

        $this->client($transport)->requestBinary('GET', '/files/rnd_1/sig');

        self::assertArrayHasKey('Authorization', $transport->calls[1]['headers']);
    }
}
