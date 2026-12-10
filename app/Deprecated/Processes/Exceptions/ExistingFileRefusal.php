<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use RuntimeException;

/**
 * A create-only write to a path that already holds a file, which is left untouched.
 *
 * @deprecated
 */
final class ExistingFileRefusal extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self("A file is already at {$path}; it was left as it is.");
    }
}
