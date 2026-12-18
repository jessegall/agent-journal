<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the comparisons of two objects through the same property or method of both.
 */
final class InstanceComparisonReader
{
    /**
     * The comparisons of two objects of one class, with that class; the types come from the given reader.
     *
     * @param  Node|array<Node>  $nodes
     * @param  Closure(Expr): (string|null)  $typeOf
     * @return list<array{comparison: Identical|NotIdentical, class: string, left: Expr, right: Expr}>
     */
    public static function comparisonsIn(Node|array $nodes, Closure $typeOf): array
    {
        $comparisons = [];

        $candidates = [
            ...NodeIndex::findInstanceOf($nodes, Identical::class),
            ...NodeIndex::findInstanceOf($nodes, NotIdentical::class),
        ];

        foreach ($candidates as $comparison) {
            $left = self::objectOf($comparison->left);
            $right = self::objectOf($comparison->right);

            $readsSameMember = $left !== null && $right !== null
                && self::memberOf($comparison->left) !== null
                && self::memberOf($comparison->left) === self::memberOf($comparison->right);

            if (! $readsSameMember) {
                continue;
            }

            $class = $typeOf($left);

            if ($class !== null && $class === $typeOf($right)) {
                $comparisons[] = [
                    'comparison' => $comparison,
                    'class' => $class,
                    'left' => $left,
                    'right' => $right,
                ];
            }
        }

        return $comparisons;
    }

    /**
     * The object the expression reads a property of, or calls a method without arguments on; null for any other one.
     */
    private static function objectOf(Expr $read): Expr|null
    {
        $isCall = $read instanceof MethodCall && $read->args === [];

        if (! $isCall && ! $read instanceof PropertyFetch) {
            return null;
        }

        return $read->var;
    }

    /**
     * The property or the method the expression reads, the method with its brackets; null for any other expression.
     */
    private static function memberOf(Expr $read): string|null
    {
        $isNamed = ($read instanceof MethodCall || $read instanceof PropertyFetch) && $read->name instanceof Identifier;

        if (! $isNamed) {
            return null;
        }

        $name = $read->name->toString();

        if ($read instanceof MethodCall) {
            return "{$name}()";
        }

        return $name;
    }
}
