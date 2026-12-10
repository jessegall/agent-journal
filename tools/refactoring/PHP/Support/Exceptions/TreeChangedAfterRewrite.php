<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use LogicException;

/**
 * A step changed a file's tree after another rewrote its text, so the tree no longer matches the code.
 */
final class TreeChangedAfterRewrite extends LogicException
{
    public static function file(string $path): self
    {
        return new self("{$path} had its text rewritten, so no later step may change its tree. Run text steps last.");
    }
}
