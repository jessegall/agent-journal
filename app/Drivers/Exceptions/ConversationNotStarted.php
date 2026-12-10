<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use LogicException;

/**
 * A run asked for its conversation's id before the program started the conversation.
 */
final class ConversationNotStarted extends LogicException
{
    /**
     * Refuses because the run's program has not started its conversation yet.
     */
    public static function in(string $run): self
    {
        return new self("{$run} has no conversation yet: start it before asking for its id.");
    }
}
