<?php

declare(strict_types=1);

namespace App\Engine\Testing\Exceptions;

use RuntimeException;

/**
 * Thrown when a stand-in server cannot be started.
 */
final class StandInServerUnavailable extends RuntimeException
{
    /**
     * The failure for a machine with no local port to give.
     */
    public static function noFreePort(): self
    {
        return new self('No free local port could be opened for the stand-in server.');
    }
}
