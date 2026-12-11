<?php

declare(strict_types=1);

namespace Scaluto\Tests\Webhooks;

use PHPUnit\Framework\TestCase;
use Scaluto\Webhooks\Signature;
use Scaluto\Webhooks\WebhookSignatureException;

final class SignatureTest extends TestCase
{
    private function header(int $timestamp, string ...$signatures): string
    {
        $parts = ['t=' . $timestamp];
        foreach ($signatures as $signature) {
            $parts[] = 'v1=' . $signature;
        }

        return implode(',', $parts);
    }

    private function sign(string $body, int $timestamp, string $secret): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $body, $secret);
    }

    // --- Render webhooks (signed with the raw API key) ---------------------

    public function testVerifyRenderWebhookAcceptsAValidSignature(): void
    {
        $body = '{"id":"rnd_1","status":"completed"}';
        $apiKey = 'scl_live_abc123';
        $timestamp = time();
        $header = $this->header($timestamp, $this->sign($body, $timestamp, $apiKey));

        Signature::verifyRenderWebhook($body, $header, $apiKey);
        $this->addToAssertionCount(1); // No exception thrown is the assertion.
    }

    public function testVerifyRenderWebhookRejectsATamperedBody(): void
    {
        $body = '{"id":"rnd_1","status":"completed"}';
        $apiKey = 'scl_live_abc123';
        $timestamp = time();
        $header = $this->header($timestamp, $this->sign($body, $timestamp, $apiKey));

        $tamperedBody = '{"id":"rnd_1","status":"failed"}';

        $this->expectException(WebhookSignatureException::class);
        Signature::verifyRenderWebhook($tamperedBody, $header, $apiKey);
    }

    public function testVerifyRenderWebhookRejectsTheWrongApiKey(): void
    {
        $body = '{"id":"rnd_1"}';
        $timestamp = time();
        $header = $this->header($timestamp, $this->sign($body, $timestamp, 'scl_live_correct'));

        $this->expectException(WebhookSignatureException::class);
        Signature::verifyRenderWebhook($body, $header, 'scl_live_wrong');
    }

    public function testVerifyRenderWebhookRejectsAStaleTimestamp(): void
    {
        $body = '{"id":"rnd_1"}';
        $apiKey = 'scl_live_abc123';
        $staleTimestamp = time() - 600; // 10 minutes old, outside the 300s default tolerance.
        $header = $this->header($staleTimestamp, $this->sign($body, $staleTimestamp, $apiKey));

        $this->expectException(WebhookSignatureException::class);
        $this->expectExceptionMessageMatches('/tolerance/');
        Signature::verifyRenderWebhook($body, $header, $apiKey);
    }

    public function testVerifyRenderWebhookAcceptsATimestampWithinACustomTolerance(): void
    {
        $body = '{"id":"rnd_1"}';
        $apiKey = 'scl_live_abc123';
        $timestamp = time() - 500;
        $header = $this->header($timestamp, $this->sign($body, $timestamp, $apiKey));

        Signature::verifyRenderWebhook($body, $header, $apiKey, toleranceSeconds: 600);
        $this->addToAssertionCount(1);
    }

    public function testVerifyRenderWebhookRejectsAMalformedHeaderMissingTimestamp(): void
    {
        $this->expectException(WebhookSignatureException::class);
        Signature::verifyRenderWebhook('{}', 'v1=deadbeef', 'scl_live_abc123');
    }

    public function testVerifyRenderWebhookRejectsAHeaderWithNoSignature(): void
    {
        $this->expectException(WebhookSignatureException::class);
        Signature::verifyRenderWebhook('{}', 't=' . time(), 'scl_live_abc123');
    }

    // --- Webhook endpoint deliveries (signed with whsec_... secret) --------

    public function testVerifyEndpointDeliveryAcceptsAValidSignature(): void
    {
        $body = '{"id":"evt_1","type":"render.completed"}';
        $secret = 'whsec_abc123';
        $timestamp = time();
        $header = $this->header($timestamp, $this->sign($body, $timestamp, $secret));

        Signature::verifyEndpointDelivery($body, $header, $secret);
        $this->addToAssertionCount(1);
    }

    public function testVerifyEndpointDeliveryRejectsATamperedBody(): void
    {
        $body = '{"id":"evt_1"}';
        $secret = 'whsec_abc123';
        $timestamp = time();
        $header = $this->header($timestamp, $this->sign($body, $timestamp, $secret));

        $this->expectException(WebhookSignatureException::class);
        Signature::verifyEndpointDelivery('{"id":"evt_2"}', $header, $secret);
    }

    public function testVerifyEndpointDeliveryRejectsTheWrongSecret(): void
    {
        $body = '{"id":"evt_1"}';
        $timestamp = time();
        $header = $this->header($timestamp, $this->sign($body, $timestamp, 'whsec_correct'));

        $this->expectException(WebhookSignatureException::class);
        Signature::verifyEndpointDelivery($body, $header, 'whsec_wrong');
    }

    public function testVerifyEndpointDeliveryRejectsAStaleTimestamp(): void
    {
        $body = '{"id":"evt_1"}';
        $secret = 'whsec_abc123';
        $staleTimestamp = time() - 301;
        $header = $this->header($staleTimestamp, $this->sign($body, $staleTimestamp, $secret));

        $this->expectException(WebhookSignatureException::class);
        Signature::verifyEndpointDelivery($body, $header, $secret);
    }

    public function testVerifyEndpointDeliveryDuringSecretRotationAcceptsEitherSecret(): void
    {
        $body = '{"id":"evt_1"}';
        $oldSecret = 'whsec_old';
        $newSecret = 'whsec_new';
        $timestamp = time();
        // During the 24h grace window, the delivery carries a signature for both secrets.
        $header = $this->header(
            $timestamp,
            $this->sign($body, $timestamp, $oldSecret),
            $this->sign($body, $timestamp, $newSecret),
        );

        Signature::verifyEndpointDelivery($body, $header, [$oldSecret, $newSecret]);
        $this->addToAssertionCount(1);

        // And verification still succeeds against just the old secret, or just the new one.
        Signature::verifyEndpointDelivery($body, $header, $oldSecret);
        Signature::verifyEndpointDelivery($body, $header, $newSecret);
        $this->addToAssertionCount(2);
    }

    public function testVerifyEndpointDeliveryDuringRotationRejectsANeitherMatchingSecret(): void
    {
        $body = '{"id":"evt_1"}';
        $timestamp = time();
        $header = $this->header(
            $timestamp,
            $this->sign($body, $timestamp, 'whsec_old'),
            $this->sign($body, $timestamp, 'whsec_new'),
        );

        $this->expectException(WebhookSignatureException::class);
        Signature::verifyEndpointDelivery($body, $header, ['whsec_unrelated']);
    }
}
