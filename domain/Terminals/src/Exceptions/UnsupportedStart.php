<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use LogicException;

/**
 * Thrown when a start driver is asked for a start it does not do.
 */
final class UnsupportedStart extends LogicException
{
    /**
     * A start beside a terminal that is neither a new agent nor one whose program ended there.
     */
    public static function besideTerminal(): self
    {
        return new self('Beside a terminal starts a new agent, and one whose program ended there.');
    }

    /**
     * A start at a connected machine that is neither a new agent nor a move.
     */
    public static function atMachine(): self
    {
        return new self('A connected machine starts a new agent, and one that moves there.');
    }

    /**
     * A start at a terminal that is neither a new agent nor one of an allowed chat.
     */
    public static function atTerminal(): self
    {
        return new self('A terminal starts a new agent, and one of a chat its owner allows there.');
    }
}
