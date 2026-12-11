<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Scaluto\Client;

// Pass the key explicitly...
$client = new Client(apiKey: 'scl_live_...');

// ...or let it fall back to the SCALUTO_API_KEY environment variable.
$client = new Client();

// Every option, with its default:
$client = new Client(
    apiKey: getenv('SCALUTO_API_KEY') ?: null,
    baseUrl: 'https://api.scaluto.com/v1', // override if you self-host
    timeoutMs: 60_000,                      // a sync render can itself wait up to 30s server-side
    maxRetries: 2,                          // automatic retries — see "Error handling" in the README
    defaultHeaders: ['X-My-App' => 'checkout-service'],
);

$me = $client->account->me();
printf("Connected to workspace \"%s\" on the %s plan.\n", $me->workspace['name'], $me->plan);
