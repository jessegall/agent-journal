<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use RuntimeException;

/**
 * A command or stack operation that may not join the transaction open now: another isolation, no limits, or no owner
 * that enlisted an event unit.
 *
 * @deprecated
 */
final class CommandTransactionMismatch extends RuntimeException
{
    public static function for(string $command, string $problem): self
    {
        return new self("The command {$command} cannot join the open transaction: {$problem}.");
    }

    /**
     * An open transaction no bus, stack or registered owner enlisted an event unit in: its work could never commit
     * with its facts, so it is refused before anything runs.
     */
    public static function notEnlisted(string $operation): self
    {
        return new self("{$operation} cannot join the open transaction: no owner enlisted an event unit for it.");
    }
}
