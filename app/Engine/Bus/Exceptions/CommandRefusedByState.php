<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

/**
 * A command a state of its actor refused before it ran, with the state's words.
 */
final class CommandRefusedByState extends DomainRefusal
{
    /**
     * Refuses the command with the words the state gave.
     */
    public static function withReason(string $reason): self
    {
        return new self('command.refused_by_state', $reason);
    }
}
