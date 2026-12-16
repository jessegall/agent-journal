<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A command that runs one at a time with every other command of the same lock: the bus takes the lock in the command's
 * transaction before it loads the command's records.
 */
interface SerializesCommands
{
    /**
     * The name of the lock the command takes.
     */
    public static function lockName(): string;
}
