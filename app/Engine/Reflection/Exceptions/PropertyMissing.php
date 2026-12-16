<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use RuntimeException;

/**
 * A property was requested from a reflected class that neither declares nor inherits it.
 */
final class PropertyMissing extends RuntimeException
{
    /**
     * Refuses a class that has no such property.
     */
    public static function on(string $class, string $property): self
    {
        return new self("The class {$class} has no property \${$property}.");
    }
}
