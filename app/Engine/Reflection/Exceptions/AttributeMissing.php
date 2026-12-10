<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use RuntimeException;

/**
 * A declaration was asked for an attribute it does not carry.
 */
final class AttributeMissing extends RuntimeException
{
    /**
     * Refuses a declaration that does not carry the attribute.
     */
    public static function on(string $declaration, string $type): self
    {
        return new self("The {$declaration} carries no attribute {$type}.");
    }
}
