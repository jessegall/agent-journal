<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use RuntimeException;

/**
 * A driver whose socket never opened.
 */
final class DriverUnreachable extends RuntimeException
{
    /**
     * Refuses because the driver's socket at the path did not open.
     */
    public static function at(string $socketPath): self
    {
        return new self("The driver's socket at {$socketPath} did not open.");
    }

    /**
     * Fails for a write the driver's socket took no more bytes of.
     */
    public static function writeFailed(): self
    {
        return new self("The driver's socket took no more of what was written to it.");
    }
}
