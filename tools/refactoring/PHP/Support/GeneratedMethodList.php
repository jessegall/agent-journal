<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

/**
 * The relation methods the generated API of each model holds, by model class, filled while the API is worked out so a
 * child model leaves out what its parent already generates.
 */
final class GeneratedMethodList
{
    /** @var array<string, list<string>> */
    public static array $byClass = [];

    public static function isInParentOf(string $class, string $name): bool
    {
        foreach (class_parents($class) ?: [] as $parent) {
            if (in_array($name, self::$byClass[$parent] ?? [], true)) {
                return true;
            }
        }

        return false;
    }
}
