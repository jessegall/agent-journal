<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use RuntimeException;

/**
 * Thrown when the terminal archive cannot be read.
 */
final class TerminalBundleUnreadable extends RuntimeException
{
    /**
     * The failure for an archive whose digest cannot be taken.
     */
    public static function at(string $path): self
    {
        return new self("The terminal archive at {$path} could not be read.");
    }
}
