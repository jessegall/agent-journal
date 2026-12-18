<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;

/**
 * Builds the condition that says the opposite of another one.
 */
final class OppositeConditionBuilder
{
    /**
     * Each comparison with the comparison that says the opposite.
     */
    private const array OPPOSITE_COMPARISONS = [
        BinaryOp\Identical::class => BinaryOp\NotIdentical::class,
        BinaryOp\NotIdentical::class => BinaryOp\Identical::class,
        BinaryOp\Equal::class => BinaryOp\NotEqual::class,
        BinaryOp\NotEqual::class => BinaryOp\Equal::class,
        BinaryOp\Smaller::class => BinaryOp\GreaterOrEqual::class,
        BinaryOp\GreaterOrEqual::class => BinaryOp\Smaller::class,
        BinaryOp\Greater::class => BinaryOp\SmallerOrEqual::class,
        BinaryOp\SmallerOrEqual::class => BinaryOp\Greater::class,
    ];

    /**
     * Each enum comparison method with the method that says the opposite.
     */
    private const array OPPOSITE_METHODS = [
        'is' => 'isNot',
        'isNot' => 'is',
        'isOneOf' => 'isNotOneOf',
        'isNotOneOf' => 'isOneOf',
    ];

    /**
     * Whether the opposite of the condition is written with no ! before it whole: a comparison with an opposite, an && or
     * an ||.
     */
    public static function canWriteOut(Expr $condition): bool
    {
        return isset(self::OPPOSITE_COMPARISONS[$condition::class])
            || $condition instanceof BinaryOp\BooleanAnd
            || $condition instanceof BinaryOp\BooleanOr;
    }

    /**
     * The condition that says the opposite of the given one, with no ! where it can be left out.
     */
    public static function oppositeOf(Expr $condition): Expr
    {
        if ($condition instanceof BooleanNot) {
            return $condition->expr;
        }

        if ($condition instanceof BinaryOp\BooleanAnd) {
            return new BinaryOp\BooleanOr(self::oppositeOf($condition->left), self::oppositeOf($condition->right));
        }

        if ($condition instanceof BinaryOp\BooleanOr) {
            return new BinaryOp\BooleanAnd(self::oppositeOf($condition->left), self::oppositeOf($condition->right));
        }

        if (isset(self::OPPOSITE_COMPARISONS[$condition::class]) && $condition instanceof BinaryOp) {
            $opposite = self::OPPOSITE_COMPARISONS[$condition::class];

            return new $opposite($condition->left, $condition->right);
        }

        if ($condition instanceof MethodCall && self::isEnumComparison($condition)) {
            return new MethodCall($condition->var, self::OPPOSITE_METHODS[$condition->name->name], $condition->args);
        }

        return new BooleanNot($condition);
    }

    /**
     * Whether the call is an is(), isNot(), isOneOf() or isNotOneOf() call.
     *
     * @param  MethodCall  $condition
     *
     * @phpstan-assert-if-true Identifier $condition->name
     *
     * @return bool
     */
    private static function isEnumComparison(MethodCall $condition): bool
    {
        return $condition->name instanceof Identifier && isset(self::OPPOSITE_METHODS[$condition->name->name]);
    }
}
