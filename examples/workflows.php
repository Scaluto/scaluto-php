<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Scaluto\Client;

$client = new Client();

$workflow = $client->workflows->create([
    'name' => 'Daily sales digest',
    'template_id' => 'tpl_8f2a...',
    'format' => 'png',
    'trigger' => 'schedule',
    'schedule' => ['cron' => '0 8 * * *'],
    'timezone' => 'America/New_York',
    'destination_webhook_url' => 'https://example.com/hooks/digest',
    'enabled' => true,
], ['idempotency_key' => 'daily-sales-digest']);

echo "Created workflow {$workflow->id} ({$workflow->trigger})\n";

// Run it right now, outside its schedule, and wait for the result:
$run = $client->workflows->runs->triggerAndPoll($workflow->id, ['data' => ['region' => 'EMEA']]);
echo "Run {$run->id} finished with status {$run->status}\n";
if ($run->renderId !== null) {
    $render = $client->renders->retrieve($run->renderId);
    echo "Delivered render: {$render->url}\n";
}

// Pause and resume without touching anything else:
$client->workflows->pause($workflow->id);
$client->workflows->resume($workflow->id);

// List recent runs:
foreach ($client->workflows->runs->list($workflow->id, ['limit' => 5]) as $run) {
    echo " - {$run->id}: {$run->status} (fired by {$run->firedBy})\n";
}
