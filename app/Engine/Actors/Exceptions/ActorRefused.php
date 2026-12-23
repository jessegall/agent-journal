<?php

declare(strict_types=1);

namespace App\Engine\Actors\Exceptions;

use RuntimeException;

/**
 * Refuses an actor nobody may sign in or be set to act as.
 */
final class ActorRefused extends RuntimeException
{
    /**
     * The refusal of the journal for a sign-in, a request or a tool.
     */
    public static function journalSignedIn(): self
    {
        return new self('Nobody signs in as the journal: only its own code acts as it, for the length of one piece of work.');
    }
}
