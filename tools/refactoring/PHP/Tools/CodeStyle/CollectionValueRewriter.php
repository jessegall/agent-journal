<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\CollectionValuesValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what CollectionValuesValidator finds: array_values(...->all()) becomes ...->values()->all(). Takes no
 * arguments.
 */
final class CollectionValueRewriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->chainValues(...),
        ];
    }

    /**
     * Puts the values() call into the chain in place of the array_values() around it.
     */
    private function chainValues(CodebaseTree $tree): void
    {
        foreach ($tree->files(['array_values']) as $file) {
            foreach ($file->find(CollectionValuesValidator::isValuesOfAll(...)) as $call) {
                if (! $call instanceof FuncCall) {
                    continue;
                }

                $all = $call->getArgs()[0]->value;

                if ($all instanceof MethodCall) {
                    $values = new MethodCall($all->var, 'values');

                    $file->replace($call, new MethodCall($values, 'all'));
                }
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * array_values around all() becomes values()->all(), and nothing else changes.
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
                        'The list of a collection is chained with values().',
                        new CollectionValueRewriter(),
                        [
                            'tests/Fixtures/RefactorTools/CollectionValues/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
