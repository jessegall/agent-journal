<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;

/**
 * Reads the command a handler class names in its #[Handles] attribute.
 */
final readonly class HandledCommandReader
{
    /**
     * The short name of the command the #[Handles] attribute names; none for a class without it.
     */
    public static function commandOf(Class_ $class): string|null
    {
        return self::commandNameOf($class)?->getLast();
    }

    /**
     * The name of the command the #[Handles] attribute names, in full where the names of the tree are resolved; none for
     * a class without it.
     */
    public static function commandNameOf(Class_ $class): Name|null
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0]->value ?? null;

                $isHandles = $attribute->name->getLast() === 'Handles'
                    && $argument instanceof ClassConstFetch
                    && $argument->class instanceof Name;

                if ($isHandles) {
                    return $argument->class;
                }
            }
        }

        return null;
    }
}
