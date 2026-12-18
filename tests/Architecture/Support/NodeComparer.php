<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;

/**
 * Compares two pieces of a parsed tree by their code alone: the same node types holding the same values, wherever
 * each stands in its file.
 */
final class NodeComparer
{
    /**
     * Whether the two are the same code: nodes, lists of nodes or plain values.
     */
    public static function isSame(mixed $first, mixed $second): bool
    {
        if (is_array($first)) {
            return is_array($second) && self::isSameList(array_values($first), array_values($second));
        }

        if (! $first instanceof Node) {
            return $first === $second;
        }

        if (! $second instanceof Node || $first::class !== $second::class) {
            return false;
        }

        foreach ($first->getSubNodeNames() as $name) {
            if (! self::isSame($first->{$name}, $second->{$name})) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether the two lists hold the same code at each place.
     *
     * @param  list<mixed>  $first
     * @param  list<mixed>  $second
     * @return bool
     */
    private static function isSameList(array $first, array $second): bool
    {
        if (count($first) !== count($second)) {
            return false;
        }

        foreach ($first as $index => $item) {
            if (! self::isSame($item, $second[$index])) {
                return false;
            }
        }

        return true;
    }
}
