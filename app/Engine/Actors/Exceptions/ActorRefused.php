<?php

declare(strict_types=1);

namespace App\Engine\Actors\Exceptions;

use RuntimeException;

/**
 * Refuses an actor nobody is given to act as.
 */
final class ActorRefused extends RuntimeException
{
    /**
     * The refusal to act as the journal by its id, as a sign-in, a request or a tool would.
     */
    public static function journalById(): self
    {
        return new self('Nobody acts as the journal by its id: its own code does so with actingAsJournal().');
    }
}
