<?php

namespace App\Services\Ai;

use RuntimeException;

/**
 * Thrown when the AI provider can't be reached, is rate limiting, returns
 * an error, or returns something we can't parse. Callers catch this and
 * degrade gracefully instead of showing a 500.
 */
class AiUnavailableException extends RuntimeException
{
}
