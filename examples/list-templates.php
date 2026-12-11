<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Scaluto\Client;

$client = new Client();

// The first page is available immediately, without awaiting further pages.
$page = $client->templates->list(['limit' => 10, 'q' => 'launch']);
echo "First page (" . \count($page) . " templates), has more: " . ($page->hasMore() ? 'yes' : 'no') . "\n";
foreach ($page as $template) {
    echo " - {$template->name} ({$template->id})\n";
}

// Fetch pages by hand:
$next = $page->getNextPage();
if ($next !== null) {
    echo "Second page has " . \count($next) . " templates.\n";
}

// Or walk every template across every page, fetched lazily, one page at a time:
echo "All templates matching \"launch\":\n";
foreach ($client->templates->list(['q' => 'launch'])->items() as $template) {
    echo " - {$template->name}\n";
}
