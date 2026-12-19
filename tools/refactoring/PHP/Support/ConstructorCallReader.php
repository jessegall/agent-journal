<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;

/**
 * Finds where a class is built, with new or as an attribute, and the argument that fills one parameter there.
 */
final readonly class ConstructorCallReader
{
    /**
     * Every new of the class in the file and every attribute of it.
     *
     * @param  TreeFile  $file
     * @param  string  $className
     * @return list<New_|Attribute>
     */
    public static function callsOf(TreeFile $file, string $className): array
    {
        $calls = [
            ...$file->nodesOf(New_::class),
            ...$file->nodesOf(Attribute::class),
        ];

        return array_values(array_filter($calls, static fn (New_|Attribute $call): bool => self::buildsClass($call, $className)));
    }

    /**
     * The index of the argument that fills the parameter: the one named for it, or the one at its place; null when the
     * call leaves it out.
     */
    public static function argumentIndexOf(New_|Attribute $call, int $position, string $parameter): int|null
    {
        foreach ($call->args as $index => $argument) {
            if ($argument instanceof Arg && $argument->name?->toString() === $parameter) {
                return $index;
            }
        }

        $placed = $call->args[$position] ?? null;

        if ($placed instanceof Arg && $placed->name === null) {
            return $position;
        }

        return null;
    }

    /**
     * Whether the new or the attribute builds an object of the class.
     */
    private static function buildsClass(New_|Attribute $call, string $className): bool
    {
        $class = $call instanceof Attribute ? $call->name : $call->class;

        return $class instanceof Name && $class->getLast() === $className;
    }
}
