<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds a cast joined into a string with the class it takes, such as OptionCast::class.':'.Data::class, which the
 * cast's own asCast() names.
 */
final class JoinedCastReader
{
    /**
     * Each cast that asCast() names, by its short name, with the class whose asCast() names it.
     */
    public const array NAMED_BY = [
        'OptionCast' => 'App\Engine\Options\ClearableOption',
        'DataCollection' => 'App\Engine\Data\DataCollection',
    ];

    /**
     * Each joined cast in the nodes, with the short name of its cast and the class it takes.
     *
     * @param  Node|array<Node>  $nodes
     * @return list<array{Concat, string, ClassConstFetch}>
     */
    public static function castsIn(Node|array $nodes): array
    {
        $casts = [];

        foreach (NodeIndex::findInstanceOf($nodes, Concat::class) as $join) {
            $cast = $join->left instanceof Concat ? $join->left->left : null;
            $colon = $join->left instanceof Concat ? $join->left->right : null;
            $castName = self::classNameOf($cast);
            $isJoined = $colon instanceof String_ && $colon->value === ':' && isset(self::NAMED_BY[$castName]);

            if ($isJoined && $join->right instanceof ClassConstFetch) {
                $casts[] = [
                    $join,
                    $castName,
                    $join->right,
                ];
            }
        }

        return $casts;
    }

    /**
     * The short name of the class an X::class names; empty for anything else.
     */
    private static function classNameOf(Node|null $node): string
    {
        $isClassName = $node instanceof ClassConstFetch && $node->class instanceof Name
            && $node->name instanceof Identifier && $node->name->toString() === 'class';

        if ($isClassName) {
            return $node->class->getLast();
        }

        return '';
    }
}
