<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Exceptions;

use LogicException;

/**
 * Two producers of one page chose the same prop name, so one would silently replace the other.
 *
 * @deprecated
 */
final class DuplicatePageProperty extends LogicException
{
    public static function between(string $name, string $first, string $second): self
    {
        return new self("The page prop {$name} is produced by both {$first} and {$second}.");
    }
}
