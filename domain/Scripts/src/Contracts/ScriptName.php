<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

/**
 * A word of the script language with a full name: Journal, what it belongs to, its section and its key, such as
 * Journal.Actors.Scope.Agent.
 */
interface ScriptName
{
    /**
     * The last part of its name, such as Agent.
     */
    public static function key(): string;
}
