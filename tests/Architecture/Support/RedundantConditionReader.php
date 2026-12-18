<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\LogicalAnd;
use PhpParser\Node\Expr\BinaryOp\LogicalOr;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds each chain of && or || that holds the same check twice (A && A), or a check beside its own negation (A && ! A,
 * A || ! A). Only checks that change nothing count: no assignment, no new object, and calls only of questions (is,
 * has, can...), so a call that may answer differently the second time is never taken for a repeat.
 */
final class RedundantConditionReader
{
    /**
     * The joins whose operands form one chain when the same join holds them.
     */
    private const array JOINS = [
        BooleanAnd::class,
        BooleanOr::class,
        LogicalAnd::class,
        LogicalOr::class,
    ];

    /**
     * The nodes that change something or may answer differently each time.
     */
    private const array CHANGES = [
        Expr\Assign::class,
        Expr\AssignOp::class,
        Expr\AssignRef::class,
        Expr\PreInc::class,
        Expr\PreDec::class,
        Expr\PostInc::class,
        Expr\PostDec::class,
        Expr\New_::class,
        Expr\Yield_::class,
        Expr\YieldFrom::class,
        Expr\Include_::class,
        Expr\Exit_::class,
        Expr\Print_::class,
        Expr\Eval_::class,
        Expr\ShellExec::class,
    ];

    /**
     * The name of a function or method that asks a question.
     */
    private const string QUESTION_NAME = '/^(is|has|can|should|was|does|needs)([A-Z_]|$)/';

    /**
     * Every such chain in the nodes.
     *
     * @param  Node|array<Node>  $nodes
     * @return list<RedundantCondition>
     */
    public static function conditionsIn(Node|array $nodes): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($nodes, BinaryOp::class) as $chain) {
            $condition = self::isOuterJoin($chain) ? self::redundancyOf($chain) : null;

            if ($condition !== null) {
                $found[] = $condition;
            }
        }

        return $found;
    }

    /**
     * Whether the node is a join that no join of its own kind holds.
     */
    private static function isOuterJoin(Node $node): bool
    {
        $parent = $node->getAttribute('parent');

        return in_array($node::class, self::JOINS, true) && ! ($parent instanceof Node && $parent::class === $node::class);
    }

    /**
     * The redundancy of the chain; none when each check stands once and none beside its negation.
     */
    private static function redundancyOf(BinaryOp $chain): RedundantCondition|null
    {
        $operands = array_values(array_filter(self::operandsOf($chain, $chain::class), self::changesNothing(...)));

        foreach ($operands as $index => $operand) {
            foreach (array_slice($operands, $index + 1) as $other) {
                if (NodeComparer::isSame($operand, $other)) {
                    return new RedundantCondition($chain, true);
                }

                if (self::isNegationOf($operand, $other) || self::isNegationOf($other, $operand)) {
                    return new RedundantCondition($chain, false);
                }
            }
        }

        return null;
    }

    /**
     * The checks the join holds, with those of the joins of its own kind inside it.
     *
     * @param  Expr  $node
     * @param  class-string<BinaryOp>  $join
     * @return list<Expr>
     */
    private static function operandsOf(Expr $node, string $join): array
    {
        if ($node::class !== $join || ! $node instanceof BinaryOp) {
            return [
                $node,
            ];
        }

        return [
            ...self::operandsOf($node->left, $join),
            ...self::operandsOf($node->right, $join),
        ];
    }

    /**
     * Whether the first check is the second one negated.
     */
    private static function isNegationOf(Expr $first, Expr $second): bool
    {
        return $first instanceof BooleanNot && NodeComparer::isSame($first->expr, $second);
    }

    /**
     * Whether reading the check twice gives the same answer: it changes nothing and calls only questions.
     */
    private static function changesNothing(Expr $condition): bool
    {
        return NodeIndex::findFirst($condition, self::canChange(...)) === null;
    }

    /**
     * Whether the node changes something, or is a call that asks no question.
     */
    private static function canChange(Node $node): bool
    {
        foreach (self::CHANGES as $change) {
            if ($node instanceof $change) {
                return true;
            }
        }

        if (! $node instanceof CallLike) {
            return false;
        }

        $name = match (true) {
            $node instanceof MethodCall, $node instanceof NullsafeMethodCall, $node instanceof StaticCall => $node->name,
            $node instanceof FuncCall => $node->name,
            default => null,
        };

        $text = match (true) {
            $name instanceof Identifier => $name->toString(),
            $name instanceof Name => $name->getLast(),
            default => '',
        };

        return preg_match(self::QUESTION_NAME, $text) !== 1;
    }
}
