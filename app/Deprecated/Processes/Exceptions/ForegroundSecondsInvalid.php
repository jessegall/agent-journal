<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use InvalidArgumentException;

/**
 * The foreground seconds setting holds a value outside what an agent may be kept waiting, so the journal does not
 * start with it.
 *
 * @deprecated
 */
final class ForegroundSecondsInvalid extends InvalidArgumentException
{
    public static function outOfRange(int $seconds, int $fewest, int $most): self
    {
        return new self(
            "journal.processes.foreground_seconds is {$seconds}; set it to a whole number from {$fewest} to {$most}.",
        );
    }
}
