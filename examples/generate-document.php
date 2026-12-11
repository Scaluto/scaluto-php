<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Scaluto\Client;

$client = new Client();

// Documents are always asynchronous and render a multi-page template.
$document = $client->documents->createAndPoll([
    'template_id' => 'tpl_8f2a...',
    'output' => ['modes' => ['pdf', 'images']],
    'variables' => [
        'global' => ['company_name' => 'Acme Inc'],
        'pages' => ['pg_2' => ['section_title' => 'Appendix']],
    ],
], pollOptions: ['interval_ms' => 2_000, 'timeout_ms' => 120_000]);

if ($document->status === 'succeeded') {
    echo "PDF: {$document->outputs->pdfUrl}\n";
} elseif ($document->status === 'partial') {
    echo "Some pages failed; retrying them...\n";
    $document = $client->documents->retry($document->id);
    $document = $client->documents->poll($document->id);
    echo "After retry: {$document->status}\n";
} else {
    echo "Document failed: {$document->error['message']}\n";
}
