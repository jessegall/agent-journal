<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Expr\BooleanNot;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\OppositeConditionBuilder;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what NegatedConditionScan finds: a ! before a comparison becomes the opposite operator, and a ! before an && or
 * || is written out by De Morgan, each side turned around (is and isNot, isOneOf and isNotOneOf, === and !==, a ! taken
 * off or put on) and the operator swapped. Takes no arguments.
 */
final class NegatedConditionWriter extends RefactorTool
{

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
                if (OppositeConditionBuilder::canWriteOut($negation->expr)) {
                    $file->replace($negation, OppositeConditionBuilder::oppositeOf($negation->expr));
                }
            }
        }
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
