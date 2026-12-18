<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\OptionComparisonValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Rewrites each comparison with an empty Option to Option::isNone(): an operator becomes the call, or the call turned
 * around for != and !==, and an assertion becomes assertTrue or assertFalse of it. A comparison with a filled Option
 * is left for a hand fix.
 */
final class OptionComparisonWriter extends RefactorTool
{
    /**
     * The words of the files that make an Option.
     */
    private const array MENTIONS = [
        'None',
    ];

    /**
     * The assertions that hold when the two values differ.
     */
    private const array DIFFERING_ASSERTIONS = [
        'assertNotEquals',
        'assertNotSame',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->rewriteComparisons(...),
        ];
    }

    /**
     * Rewrites every comparison with an empty Option in the codebase.
     */
    private function rewriteComparisons(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach (OptionComparisonValidator::comparisonsIn($file->statements) as $comparison) {
                $this->rewrite($file, $comparison);
            }
        }
    }

    /**
     * Puts the question to the Option in place of one comparison with an empty Option.
     */
    private function rewrite(TreeFile $file, BinaryOp|MethodCall $comparison): void
    {
        if ($comparison instanceof BinaryOp) {
            $this->rewriteOperator($file, $comparison);

            return;
        }

        $arguments = $comparison->getArgs();
        $compared = $arguments[1] ?? null;

        if ($compared === null || ! OptionComparisonValidator::isMadeNone($arguments[0]->value)) {
            return;
        }

        $assertion = self::isDifferingAssertion($comparison) ? 'assertFalse' : 'assertTrue';
        $question = self::isNoneCall($compared->value);

        $file->import(Option::class);

        $file->replace($comparison, new MethodCall($comparison->var, $assertion, [new Arg($question)]));
    }

    /**
     * Puts Option::isNone() of the other side in place of an operator with an empty Option on one side.
     */
    private function rewriteOperator(TreeFile $file, BinaryOp $operation): void
    {
        $other = match (true) {
            OptionComparisonValidator::isMadeNone($operation->right) => $operation->left,
            OptionComparisonValidator::isMadeNone($operation->left) => $operation->right,
            default => null,
        };

        if ($other === null) {
            return;
        }

        $question = self::isNoneCall($other);
        $isDiffering = $operation instanceof NotIdentical || $operation instanceof NotEqual;
        $rewritten = $isDiffering ? new BooleanNot($question) : $question;

        $file->import(Option::class);

        $file->replace($operation, $rewritten);
    }

    /**
     * Whether the assertion asserts that its two values differ.
     */
    private static function isDifferingAssertion(MethodCall $comparison): bool
    {
        return $comparison->name instanceof Identifier
            && in_array($comparison->name->toString(), self::DIFFERING_ASSERTIONS, true);
    }

    /**
     * The call Option::isNone($value).
     */
    private static function isNoneCall(Expr $value): StaticCall
    {
        return new StaticCall(new Name('Option'), 'isNone', [new Arg($value)]);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'a comparison with an empty Option becomes Option::isNone, an assertion assertTrue of it',
                        new OptionComparisonWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionComparisons/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
