<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Reflection;

use Closure;

/**
 * Reads a class constant by its name for a scan that finds the name in source, a private one included.
 */
final class ClassConstant
{
    /**
     * The value of the class's constant of this name, its own or inherited; null when it has none.
     */
    public static function valueOf(string $class, string $name): mixed
    {
        return Closure::bind(
            static fn (): mixed => defined("self::{$name}") ? constant("self::{$name}") : null,
            null,
            $class,
        )?->__invoke();
    }
}
