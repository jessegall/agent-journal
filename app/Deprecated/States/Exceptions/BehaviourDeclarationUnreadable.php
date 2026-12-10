<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use PhpParser\Error;
use RuntimeException;

/**
 * @deprecated
 */
final class BehaviourDeclarationUnreadable extends RuntimeException
{
    public static function missingSource(string $state): self
    {
        return new self("Cannot read the behavior declaration for {$state}.");
    }

    public static function malformedSource(string $state, Error $failure): self
    {
        return new self("Cannot parse the behavior declaration for {$state}.", previous: $failure);
    }

    public static function missingMethod(string $state): self
    {
        return new self("Cannot locate the behavior declaration for {$state}.");
    }
}
