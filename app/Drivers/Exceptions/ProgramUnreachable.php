<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use RuntimeException;

/**
 * A program whose socket never opened.
 */
final class ProgramUnreachable extends RuntimeException
{
    /**
     * Refuses because the program's socket at the path did not open.
     */
    public static function at(string $socketPath): self
    {
        return new self("The program's socket at {$socketPath} did not open.");
    }

    /**
     * Fails for a write the program's socket took no more bytes of.
     */
    public static function writeFailed(): self
    {
        return new self("The program's socket took no more of what was written to it.");
    }
}
