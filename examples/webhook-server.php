<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

/**
 * A minimal webhook receiver covering both of Scaluto's signing schemes.
 * Run with: php -S localhost:8080 examples/webhook-server.php
 *
 *   - POST /webhooks/render   — a render's or document's own output.webhook_url
 *   - POST /webhooks/events   — a subscribed webhook endpoint (POST /v1/webhooks)
 */

use Scaluto\Webhooks\Signature;
use Scaluto\Webhooks\WebhookSignatureException;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$rawBody = file_get_contents('php://input');
$signatureHeader = $_SERVER['HTTP_X_SCALUTO_SIGNATURE'] ?? '';

try {
    if ($path === '/webhooks/render') {
        // Signed with the API key that created the render/document.
        $apiKey = getenv('SCALUTO_API_KEY') ?: '';
        Signature::verifyRenderWebhook($rawBody, $signatureHeader, $apiKey);

        $event = $_SERVER['HTTP_X_SCALUTO_EVENT'] ?? '';
        $payload = json_decode($rawBody, true, flags: JSON_THROW_ON_ERROR);
        error_log("Render webhook: {$event} for {$payload['id']} (status {$payload['status']})");
    } elseif ($path === '/webhooks/events') {
        // Signed with this endpoint's own whsec_... secret. Keep both the
        // current and just-rotated secret for 24h after rotating — a
        // delivery sent during that window carries a signature for either.
        $currentSecret = getenv('SCALUTO_WEBHOOK_SECRET') ?: '';
        $previousSecret = getenv('SCALUTO_WEBHOOK_SECRET_PREVIOUS') ?: null;
        $secrets = $previousSecret !== null ? [$currentSecret, $previousSecret] : $currentSecret;

        Signature::verifyEndpointDelivery($rawBody, $signatureHeader, $secrets);

        $deliveryId = $_SERVER['HTTP_X_SCALUTO_DELIVERY'] ?? '';
        $event = json_decode($rawBody, true, flags: JSON_THROW_ON_ERROR);
        error_log("Delivery {$deliveryId}: event {$event['type']}");
    } else {
        http_response_code(404);
        exit;
    }

    // Answer with any 2xx within 15 seconds — Scaluto retries on anything else.
    http_response_code(200);
    echo 'ok';
} catch (WebhookSignatureException $e) {
    http_response_code(400);
    echo 'Invalid signature: ' . $e->getMessage();
}
