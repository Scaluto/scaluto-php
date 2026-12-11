<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Scaluto\Client;

$client = new Client();

// A still render is synchronous by default: this call waits (up to 30s) for
// the finished image and returns it directly.
$render = $client->renders->create([
    'template_id' => 12, // the number shown in the editor's API tab, or the template's UUID
    'modifications' => [
        'title' => ['text' => 'Launch day', 'color' => '#ffffff', 'font_size' => 64],
        'logo' => ['image_url' => 'https://example.com/logo.png'],
    ],
    'metadata' => ['order_id' => '8841'],
    'external_id' => 'order-8841',
], ['idempotency_key' => 'order-8841-render']); // safe to retry this exact call

if ($render->status === 'completed') {
    echo "Rendered: {$render->url}\n";
} else {
    // Ran past the 30s sync wait, or you asked for output.mode = "async" / a gif.
    $render = $client->renders->poll($render->id);
    echo "Rendered: {$render->url}\n";
}

// Or do both of the above in one call:
$render = $client->renders->createAndPoll(['template_id' => 12, 'output' => ['format' => 'gif']]);
echo "GIF rendered: {$render->url}\n";
