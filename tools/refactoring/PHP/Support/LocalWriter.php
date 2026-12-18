<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;

/**
 * Writes an expression as a local just before the statement it stands in, and uses the local where it stood.
 */
final readonly class LocalWriter
{
    /**
     * Puts `$name = <expression>;` before the statement and the local in the expression's place.
     */
    public static function writeLocal(Stmt $statement, Expr $expression, string $name): void
    {
        $holder = $expression->getAttribute('parent');
        $assignment = new Expr\Assign(new Expr\Variable($name), $expression);
        $assigned = new Stmt\Expression($assignment);
        $container = $statement->getAttribute('parent');
        $local = new Expr\Variable($name);

        $local->setAttribute('parent', $holder);

        foreach ($holder->getSubNodeNames() as $property) {
            if ($expression === $holder->$property) {
                $holder->$property = $local;
            }
        }

        // Printed afresh, the node drops the brackets that held the expression, such as ($greeting)->phrase().
        $holder->setAttribute('origNode', null);

        $expression->setAttribute('parent', $assignment);
        $assignment->setAttribute('parent', $assigned);
        $assigned->setAttribute('parent', $container);

        foreach ($container->getSubNodeNames() as $property) {
            $statements = is_array($container->$property) ? array_values($container->$property) : [];
            $position = array_search($statement, $statements, true);

            if ($position !== false) {
                array_splice($container->$property, $position, 0, [$assigned]);

                return;
            }
        }
    }

    /**
     * The statement the expression stands in, directly in a list of statements; none inside an arrow function or a
     * closure's expression, which have no statement to stand before.
     */
    public static function statementOf(Node $node): Stmt|null
    {
        for ($child = $node, $parent = $node->getAttribute('parent'); $parent instanceof Node; $child = $parent, $parent = $parent->getAttribute('parent')) {
            if ($parent instanceof Expr\ArrowFunction) {
                return null;
            }

            if ($child instanceof Stmt && ($parent instanceof Stmt || $parent instanceof FunctionLike)) {
                return $child;
            }
        }

        return null;
    }
}
