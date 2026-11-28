<?php

namespace App\Services\Ai;

/** Internal: one model is overloaded or not available; the client tries the next fallback. */
class ModelUnavailable extends \RuntimeException
{
}
