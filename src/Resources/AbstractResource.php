<?php

declare(strict_types=1);

namespace Scaluto\Resources;

use Scaluto\Http\HttpClient;

/** Base class every resource namespace (`$client->renders`, `$client->templates`, …) extends. */
abstract class AbstractResource
{
    public function __construct(protected readonly HttpClient $http)
    {
    }
}
