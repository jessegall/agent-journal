<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use RuntimeException;

/**
 * An attribute's constructor asked for the very attribute it was building.
 */
final class AttributeBuiltRecursively extends RuntimeException
{
    /**
     * Refuses an attribute that asked for itself while it was being built.
     */
    public static function on(string $declaration, string $attribute): self
    {
        return new self("Building the attribute {$attribute} of the {$declaration} asked for itself.");
    }
}
