<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use RuntimeException;

/**
 * A method was requested from a reflected class that neither declares nor inherits it.
 */
final class MethodMissing extends RuntimeException
{
    /**
     * Refuses a class that has no such method.
     */
    public static function on(string $class, string $method): self
    {
        return new self("The class {$class} has no method {$method}.");
    }
}
