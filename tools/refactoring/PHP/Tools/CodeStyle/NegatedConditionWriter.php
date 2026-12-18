<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what NegatedConditionScan finds: a ! before a comparison becomes the opposite operator, and a ! before an && or
 * || is written out by De Morgan, each side turned around (is and isNot, isOneOf and isNotOneOf, === and !==, a ! taken
 * off or put on) and the operator swapped. Takes no arguments.
 */
final class NegatedConditionWriter extends RefactorTool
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

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeOutNegations(...),
        ];
    }

    /**
     * Replaces each negated comparison, && and || across the tree with the condition that says the same plainly.
     */
    private function writeOutNegations(CodebaseTree $tree): void
    {
        foreach ($tree->files(['!']) as $file) {
            foreach ($file->nodesOf(BooleanNot::class) as $negation) {
                if (self::isWrittenOut($negation->expr)) {
                    $file->replace($negation, self::oppositeOf($negation->expr));
                }
            }
        }
    }

    /**
     * Whether the negated condition is one this tool writes out: a comparison with an opposite, an && or an ||.
     */
    private static function isWrittenOut(Expr $condition): bool
    {
        return isset(self::OPPOSITE_COMPARISONS[$condition::class])
            || $condition instanceof BinaryOp\BooleanAnd
            || $condition instanceof BinaryOp\BooleanOr;
    }

    /**
     * The condition that says the opposite of the given one, with no ! where it can be left out.
     */
    private static function oppositeOf(Expr $condition): Expr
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

        if (self::isEnumComparison($condition)) {
            return new MethodCall($condition->var, self::OPPOSITE_METHODS[$condition->name->name], $condition->args);
        }

        return new BooleanNot($condition);
    }

    /**
     * Whether the condition is an is(), isNot(), isOneOf() or isNotOneOf() call.
     *
     * @param  Expr  $condition
     *
     * @phpstan-assert-if-true MethodCall $condition
     * @phpstan-assert-if-true Identifier $condition->name
     *
     * @return bool
     */
    private static function isEnumComparison(Expr $condition): bool
    {
        return $condition instanceof MethodCall
            && $condition->name instanceof Identifier
            && isset(self::OPPOSITE_METHODS[$condition->name->name]);
    }

    // ----------[ Tests ]----------

    /**
     * A negated comparison, && or || is written out with each side turned around.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A negated comparison takes the opposite operator and a negated && or || is written out by De Morgan.',
                        new NegatedConditionWriter(),
                        [
                            'tests/Fixtures/RefactorTools/NegatedConditions/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
