<?php

declare(strict_types=1);

namespace Scaluto\Exception;

/**
 * Base class for every exception this SDK throws. Catch this to handle any
 * Scaluto SDK failure generically, or catch one of the more specific
 * subclasses below to handle a particular case.
 *
 * Never carries the API key: the key only ever appears in the
 * `Authorization` header of the underlying HTTP request, never in a message
 * here.
 */
abstract class ScalutoException extends \RuntimeException
{
}
