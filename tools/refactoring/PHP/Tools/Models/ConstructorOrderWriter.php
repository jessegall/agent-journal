<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ConstructorOrderReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what ConstructorOrderValidator finds: puts each constructor's set-up statements in their order, keeping the
 * order of statements of one kind. Run as php tools/refactor constructor-orders statement-spacing [--apply].
 */
final class ConstructorOrderWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a constructor.
     */
    private const array MENTIONS = [
        'new self()',
        'new static()',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->orderConstructors(...),
        ];
    }

    /**
     * Sorts the set-up of every constructor that is out of order.
     */
    private function orderConstructors(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (ConstructorOrderReader::unorderedIn($class) as [$method, $statements, $sorted]) {
                    $body = array_values($method->stmts ?? []);
                    $start = (int) array_search($statements[0], $body, true);

                    array_splice($body, $start, count($statements), $sorted);

                    $method->stmts = $body;

                    $file->markChanged();
                }
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a constructor set up out of order is put in order',
                        new ConstructorOrderWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ConstructorOrders/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
