<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * One statement of a script, such as IF or SEND.
 */
interface ScriptStatement
{
    /**
     * The line of the script the statement begins on.
     */
    public int $line { get; }
}
