<?php

declare(strict_types=1);

namespace Scaluto\Webhooks;

/**
 * Verifies the two distinct webhook-signing schemes Scaluto uses (see
 * docs/api.md#render-webhooks and docs/api.md#delivery-and-signing). Both
 * share the same wire format and verification algorithm — only the signing
 * secret differs — so both go through {@see verify()} internally.
 *
 * `X-Scaluto-Signature: t=<unix seconds>,v1=<hex hmac-sha256>[,v1=<hex>]`
 * signs `"{t}.{raw body}"`. A second `v1` only ever appears during a webhook
 * endpoint's 24-hour secret-rotation grace window.
 */
final class Signature
{
    /** Seconds of clock skew tolerated before a signature is rejected as stale/replayed, matching docs/api.md. */
    public const DEFAULT_TOLERANCE_SECONDS = 300;

    private function __construct()
    {
        // Static-only: never instantiated.
    }

    /**
     * Verifies a **render webhook** (`output.webhook_url` on
     * `POST /v1/renders` or `POST /v1/documents`) — signed with the API key
     * that created the render/document, per docs/api.md#render-webhooks. You
     * already hold that key, so there is no second secret to manage.
     *
     * @param string $rawBody The exact, unparsed request body bytes your
     *   server received — never a re-serialized `json_decode`/`json_encode`
     *   round trip, which can change whitespace and break the byte-for-byte match.
     * @param string $signatureHeader The raw `X-Scaluto-Signature` header value.
     * @param string $apiKey The API key that created the render/document.
     * @param int $toleranceSeconds Clock-skew tolerance; defaults to {@see DEFAULT_TOLERANCE_SECONDS}.
     * @throws WebhookSignatureException if the signature is missing, malformed, stale, or does not match.
     */
    public static function verifyRenderWebhook(
        string $rawBody,
        string $signatureHeader,
        string $apiKey,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
    ): void {
        self::verify($rawBody, $signatureHeader, [$apiKey], $toleranceSeconds);
    }

    /**
     * Verifies an **event delivery** sent to a webhook endpoint created with
     * `POST /v1/webhooks` — signed with that endpoint's own `whsec_...`
     * secret, per docs/api.md#delivery-and-signing.
     *
     * During the 24-hour grace window after
     * {@see \Scaluto\Resources\Webhooks::rotateSecret()}, pass both the old
     * and new secret; the header may carry a signature for either one, and
     * this accepts a match against any secret given.
     *
     * @param string $rawBody The exact, unparsed request body your server received.
     * @param string $signatureHeader The raw `X-Scaluto-Signature` header value.
     * @param string|list<string> $secret The endpoint's `whsec_...` secret, or `[old, new]` during rotation.
     * @param int $toleranceSeconds Clock-skew tolerance; defaults to {@see DEFAULT_TOLERANCE_SECONDS}.
     * @throws WebhookSignatureException if the signature is missing, malformed, stale, or matches none of the given secrets.
     */
    public static function verifyEndpointDelivery(
        string $rawBody,
        string $signatureHeader,
        string|array $secret,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
    ): void {
        $secrets = \is_array($secret) ? $secret : [$secret];
        self::verify($rawBody, $signatureHeader, $secrets, $toleranceSeconds);
    }

    /** @param list<string> $secrets */
    private static function verify(string $rawBody, string $signatureHeader, array $secrets, int $toleranceSeconds): void
    {
        [$timestamp, $signatures] = self::parseHeader($signatureHeader);

        $ageSeconds = abs(time() - $timestamp);
        if ($ageSeconds > $toleranceSeconds) {
            throw new WebhookSignatureException(
                sprintf('Signature timestamp is %ds old, outside the %ds tolerance', $ageSeconds, $toleranceSeconds),
            );
        }

        $signedPayload = $timestamp . '.' . $rawBody;
        foreach ($secrets as $secret) {
            $expected = hash_hmac('sha256', $signedPayload, $secret);
            foreach ($signatures as $signature) {
                if (self::hashEquals($signature, $expected)) {
                    return;
                }
            }
        }

        throw new WebhookSignatureException('No signature matched the expected HMAC for any provided secret');
    }

    /**
     * @return array{0: int, 1: list<string>}
     */
    private static function parseHeader(string $header): array
    {
        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            $part = trim($part);
            $pair = explode('=', $part, 2);
            if (\count($pair) !== 2) {
                continue;
            }
            [$key, $value] = $pair;
            if ($key === 't' && $value !== '' && is_numeric($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null) {
            throw new WebhookSignatureException(sprintf('Malformed X-Scaluto-Signature header: missing or invalid "t": %s', $header));
        }
        if ($signatures === []) {
            throw new WebhookSignatureException(sprintf('Malformed X-Scaluto-Signature header: no "v1" value: %s', $header));
        }

        return [$timestamp, $signatures];
    }

    /** Timing-safe comparison of two hex-encoded HMACs. */
    private static function hashEquals(string $hexSignature, string $hexExpected): bool
    {
        // hash_equals() is already constant-time for equal-length strings;
        // comparing the raw hex strings directly (rather than decoding to
        // binary first) is just as safe and avoids rejecting a
        // non-hex-but-same-length value with a hard error.
        return hash_equals($hexExpected, $hexSignature);
    }
}
