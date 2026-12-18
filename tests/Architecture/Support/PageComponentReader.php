<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the component a page object renders.
 */
final readonly class PageComponentReader
{
    /**
     * The component a page object renders: its COMPONENT constant or what its component() returns as a literal.
     */
    public static function componentOf(Class_ $class): string|null
    {
        foreach (NodeIndex::findInstanceOf($class->stmts, ClassConst::class) as $declaration) {
            foreach ($declaration->consts as $const) {
                if ($const->name->toString() === 'COMPONENT' && $const->value instanceof String_) {
                    return $const->value->value;
                }
            }
        }

        $method = $class->getMethod('component');
        $first = $method instanceof ClassMethod ? ($method->stmts[0] ?? null) : null;

        if ($first instanceof Return_ && $first->expr instanceof String_) {
            return $first->expr->value;
        }

        return null;
    }
}
