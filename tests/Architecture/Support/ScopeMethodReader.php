<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassMethod;

/**
 * Finds a model's scope methods, for the rules and the refactor tools alike.
 */
final class ScopeMethodReader
{
    /**
     * Whether the method is a scope marked with the #[Scope] attribute.
     */
    public static function isMarkedScope(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Scope') {
                    return true;
                }
            }
        }

        return false;
    }
}
