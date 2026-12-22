<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds X::from(['key' => value]) outside X, where the value is an enum case or a new object, whose class can choose
 * a maker of X: X::from(value) with X::fromValueClass().
 */
final class OneValueBuildReader
{
    /**
     * Each such build in the nodes.
     *
     * @param  Node|array<Node>  $nodes
     * @param  Closure(string): bool  $isEnum  whether the class is an enum
     * @return list<OneValueBuild>
     */
    public static function buildsIn(Node|array $nodes, Closure $isEnum): array
    {
        $builds = [];

        foreach (NodeIndex::findInstanceOf($nodes, StaticCall::class) as $call) {
            $build = self::buildOf($call, $isEnum);

            if ($build !== null) {
                $builds[] = $build;
            }
        }

        return $builds;
    }

    /**
     * The build the call is, or none.
     *
     * @param  StaticCall  $call
     * @param  Closure(string): bool  $isEnum
     * @return OneValueBuild|null
     */
    private static function buildOf(StaticCall $call, Closure $isEnum): OneValueBuild|null
    {
        $isFrom = $call->class instanceof Name && $call->name instanceof Identifier && $call->name->toString() === 'from'
            && count($call->args) === 1 && $call->args[0] instanceof Arg && $call->args[0]->value instanceof Array_;

        if (! $isFrom) {
            return null;
        }

        $builtClass = self::fullNameOf($call->class);
        $items = $call->args[0]->value->items;
        $item = $items[0] ?? null;
        $isOneKeyed = count($items) === 1 && $item instanceof ArrayItem && $item->key instanceof String_ && ! $item->unpack;

        if (! $isOneKeyed || self::isInside($call, $builtClass)) {
            return null;
        }

        $valueClass = self::classOfValue($item->value, $isEnum);

        if ($valueClass === null) {
            return null;
        }

        return new OneValueBuild($call, $builtClass, $item->key->value, $item->value, $valueClass);
    }

    /**
     * The class of an enum case or a new object; none for any other value.
     *
     * @param  Node  $value
     * @param  Closure(string): bool  $isEnum
     * @return string|null
     */
    private static function classOfValue(Node $value, Closure $isEnum): string|null
    {
        if ($value instanceof New_ && $value->class instanceof Name && ! $value->class->isSpecialClassName()) {
            return self::fullNameOf($value->class);
        }

        $isCase = $value instanceof ClassConstFetch
            && $value->class instanceof Name
            && ! $value->class->isSpecialClassName()
            && $value->name instanceof Identifier && $value->name->toString() !== 'class';

        if ($isCase && $isEnum(self::fullNameOf($value->class))) {
            return self::fullNameOf($value->class);
        }

        return null;
    }

    /**
     * The full name a name stands for, also in a tree that keeps names as written.
     */
    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }

    /**
     * Whether the call stands in the class it builds, or names it as self or static.
     */
    private static function isInside(StaticCall $call, string $builtClass): bool
    {
        if (in_array(strtolower($builtClass), ['self', 'static'], true)) {
            return true;
        }

        $parent = $call->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof ClassLike) {
            $parent = $parent->getAttribute('parent');
        }

        return $parent instanceof ClassLike && $parent->namespacedName?->toString() === $builtClass;
    }
}
