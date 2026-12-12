<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Stmt;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Where a blank line is missing around a statement that yields: one stands above and below each, but one-line yields
 * that follow each other may stand together.
 */
final class YieldSpacing
{
    /**
     * The line numbers after which a blank line is missing, in order.
     *
     * @param  list<Node>  $statements
     * @return list<int>
     */
    public static function linesNeedingBlankAfter(array $statements): array
    {
        $lines = [];

        foreach (NodeIndex::find($statements, self::holdsStatements(...)) as $holder) {
            if (property_exists($holder, 'stmts') && is_array($holder->stmts)) {
                array_push($lines, ...self::missingIn(array_values($holder->stmts)));
            }
        }

        $unique = array_values(array_unique($lines));
        sort($unique);

        return $unique;
    }

    /**
     * The lines after which one list of statements lacks a blank line around a yield.
     *
     * @param  list<Stmt>  $statements
     * @return list<int>
     */
    private static function missingIn(array $statements): array
    {
        $lines = [];

        foreach ($statements as $index => $statement) {
            if (! self::yields($statement)) {
                continue;
            }

            $previous = $statements[$index - 1] ?? null;
            $next = $statements[$index + 1] ?? null;

            if ($previous !== null && ! self::mayStandTogether($previous, $statement) && ! self::isBlankBetween($previous, $statement)) {
                $lines[] = $previous->getEndLine();
            }

            if ($next !== null && ! self::mayStandTogether($statement, $next) && ! self::isBlankBetween($statement, $next)) {
                $lines[] = $statement->getEndLine();
            }
        }

        return $lines;
    }

    /**
     * Whether the two statements are one-line yields, which may stand together.
     */
    private static function mayStandTogether(Stmt $first, Stmt $second): bool
    {
        return self::yields($first) && self::yields($second) && self::isOneLine($first) && self::isOneLine($second);
    }

    /**
     * Whether a blank line stands between the two statements, the second's comments counted as part of it.
     */
    private static function isBlankBetween(Stmt $first, Stmt $second): bool
    {
        $comments = $second->getComments();
        $secondStart = $comments === [] ? $second->getStartLine() : $comments[0]->getStartLine();

        return $secondStart - $first->getEndLine() >= 2;
    }

    /**
     * Whether the statement fits on one line.
     */
    private static function isOneLine(Stmt $statement): bool
    {
        return $statement->getStartLine() === $statement->getEndLine();
    }

    /**
     * Whether the node holds a list of statements, such as a method's body.
     */
    private static function holdsStatements(Node $node): bool
    {
        return property_exists($node, 'stmts') && is_array($node->stmts) && $node->stmts !== [];
    }

    /**
     * Whether the statement yields: an expression or a return whose value holds a yield, never a block that holds one.
     */
    private static function yields(Stmt $statement): bool
    {
        $isSimple = $statement instanceof Stmt\Expression || $statement instanceof Stmt\Return_;

        return $isSimple && NodeIndex::findFirst([$statement], self::isYield(...)) !== null;
    }

    /**
     * Whether the node is a yield or a yield from.
     */
    private static function isYield(Node $node): bool
    {
        return $node instanceof Yield_ || $node instanceof YieldFrom;
    }
}
