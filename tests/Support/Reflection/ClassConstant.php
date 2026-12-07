<?php

declare(strict_types=1);

namespace Tests\Support\Reflection;

/**
 * Reads a class constant by its name for a scan that finds the name in source.
 */
final class ClassConstant
{
    /**
     * The value of the class's constant of this name, its own or inherited; null when it has none.
     */
    public static function valueOf(string $class, string $name): mixed
    {
        $constant = "{$class}::{$name}";

        if (! defined($constant)) {
            return null;
        }

        return constant($constant);
    }
}
