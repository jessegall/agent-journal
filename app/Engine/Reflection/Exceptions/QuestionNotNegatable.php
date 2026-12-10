<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use LogicException;

/**
 * not() was asked something that is no yes-or-no question of a Reflector, so it has no answer to turn around.
 */
final class QuestionNotNegatable extends LogicException
{
    /**
     * Refuses a question that has no yes or no answer to turn around.
     */
    public static function for(string $method): self
    {
        return new self("Reflector::{$method}() answers no yes or no, so not() cannot turn it around.");
    }
}
