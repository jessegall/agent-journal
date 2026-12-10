<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Exceptions;

use RuntimeException;

/**
 * A line socket carried a line longer than the journal reads; the line is never cut short and read as whole.
 *
 * @deprecated
 */
final class LineTooLong extends RuntimeException
{
    public static function over(int $byteLimit): self
    {
        return new self("A line socket carried a line of more than {$byteLimit} bytes.");
    }
}
