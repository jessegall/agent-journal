<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Navigation\Exceptions;

use RuntimeException;

/**
 * A path whose links lead round in a loop, so it names no file.
 *
 * @deprecated
 */
final class LinkLoop extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self("{$path} goes through links that lead round in a loop.");
    }
}
