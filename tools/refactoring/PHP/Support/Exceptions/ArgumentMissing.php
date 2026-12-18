<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;

/**
 * A tool run without an argument it cannot work without.
 */
final class ArgumentMissing extends RuntimeException
{
    /**
     * The refusal for the argument at the position, named by what it holds.
     */
    public static function at(int $position, string $holds): self
    {
        return new self("Argument {$position} is missing: give {$holds}.");
    }
}
