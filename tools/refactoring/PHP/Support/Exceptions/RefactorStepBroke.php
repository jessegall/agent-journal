<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use PhpParser\Error;
use RuntimeException;

/**
 * A refactor step left a file that no longer parses; nothing is written.
 */
final class RefactorStepBroke extends RuntimeException
{
    public static function file(string $step, string $path, Error $error): self
    {
        return new self("The step {$step} left {$path} unparsable: {$error->getMessage()}. Nothing was written.");
    }
}
