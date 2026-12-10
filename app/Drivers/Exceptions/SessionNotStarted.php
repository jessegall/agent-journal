<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use LogicException;

/**
 * A run asked for its session's id before the program started the session.
 */
final class SessionNotStarted extends LogicException
{
    /**
     * Refuses because the run's program has not started its session yet.
     */
    public static function in(string $run): self
    {
        return new self("{$run} has no session yet: start it before asking for its id.");
    }
}
