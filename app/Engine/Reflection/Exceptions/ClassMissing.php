<?php

declare(strict_types=1);

namespace App\Engine\Reflection\Exceptions;

use RuntimeException;

/**
 * A reflection was requested for a class, interface, trait or enum that no autoloader can load.
 */
final class ClassMissing extends RuntimeException
{
    /**
     * Refuses a name no autoloader can load.
     */
    public static function for(string $name): self
    {
        return new self("No class, interface, trait or enum named {$name} can be loaded.");
    }
}
