<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Scaluto\Client;

$client = new Client();

$csv = "name,title\nAlice,Engineer\nBob,Designer\n";

$job = $client->bulkJobs->create([
    'file_name' => 'team-badges.csv',
    'csv' => $csv,
    'template_id' => 'tpl_8f2a...',
    'format' => 'png',
], ['idempotency_key' => 'team-badges-2026-11']);

echo "Bulk job {$job->id}: {$job->totalRecords} rows, status {$job->status}\n";

// On /v1 this is a tracking object, not a one-call pipeline: report progress
// as you go, then close it out.
if ($job->status === 'awaiting_approval') {
    // Approve it in the app, then:
    $job = $client->bulkJobs->update($job->id, ['status' => 'running']);
}

$job = $client->bulkJobs->complete($job->id);
echo "Closed bulk job {$job->id}: {$job->renderedCount} rendered, {$job->failedCount} failed.\n";
