<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use RuntimeException;

/**
 * An attribute was requested from a declaration that does not carry it.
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
