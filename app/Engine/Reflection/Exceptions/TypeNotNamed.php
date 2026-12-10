<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use RuntimeException;

/**
 * A union or intersection type was asked for the one name only a named type has.
 */
final class TypeNotNamed extends RuntimeException
{
    /**
     * Refuses a union or intersection where one named type is needed.
     */
    public static function for(string $type): self
    {
        return new self("The type {$type} is a union or intersection, not one named type.");
    }
}
