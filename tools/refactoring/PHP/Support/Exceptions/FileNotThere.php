<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use LogicException;

/**
 * A step asked for the code of a file that is not there and that no step wrote.
 */
final class FileNotThere extends LogicException
{
    public static function file(string $path): self
    {
        return new self("{$path} is not there, so it has no code. Ask its written code, which may be none.");
    }
}
