<?php

declare(strict_types=1);

namespace App\Engine\Actors\Exceptions;

use RuntimeException;

/**
 * Refuses to name the acting actor while nobody acts.
 */
final class ActorMissing extends RuntimeException
{
    /**
     * The refusal while no actor has been set to act.
     */
    public static function nobodyActing(): self
    {
        return new self('Nobody acts now: a sign-in, a driver run or a test sets the acting actor first.');
    }
}
