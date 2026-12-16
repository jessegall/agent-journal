<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use LogicException;

/**
 * not() was given something that is no yes-or-no predicate of a Reflector, so it has no result to turn around.
 */
final class PredicateNotNegatable extends LogicException
{
    /**
     * Refuses a method that has no yes or no result to turn around.
     */
    public static function for(string $method): self
    {
        return new self("Reflector::{$method}() answers no yes or no, so not() cannot turn it around.");
    }
}
