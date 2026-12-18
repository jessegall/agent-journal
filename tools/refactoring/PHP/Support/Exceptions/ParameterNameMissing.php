<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use LogicException;

/**
 * A parameter without a plain variable name, which only code that does not parse has.
 */
final class ParameterNameMissing extends LogicException
{
    /**
     * The refusal for the parameter on that line.
     */
    public static function at(int $line): self
    {
        return new self("The parameter on line {$line} has no plain variable name, so its code cannot be written.");
    }
}
