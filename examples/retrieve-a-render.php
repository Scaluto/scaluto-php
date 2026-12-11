<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Scaluto\Client;
use Scaluto\Exception\NotFoundException;

$client = new Client();

try {
    $render = $client->renders->retrieve('rnd_5d3a8f0e6b0c4f58');
    echo "Status: {$render->status}\n";
    echo "URL: " . ($render->url ?? '(not ready yet)') . "\n";
    echo "Expires at: " . ($render->expiresAt ?? 'n/a') . "\n";

    if ($render->ignoredModifications !== []) {
        echo "Ignored modifications: " . implode(', ', $render->ignoredModifications) . "\n";
    }
} catch (NotFoundException) {
    echo "No such render in this workspace.\n";
}
