<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\NullColumnReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what NullColumnValidator finds: $this->folder = null becomes $this->folder->clear(). Run as
 * php tools/refactor option-clears [--apply].
 */
final class OptionClearWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a write.
     */
    private const array MENTIONS = [
        '= null;',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->clearColumns(...),
        ];
    }

    /**
     * Empties each Option column through clear().
     */
    private function clearColumns(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (NullColumnReader::writesIn($class) as [$statement, $column]) {
                    $statement->expr = new MethodCall($column, 'clear');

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
                        'null written to an Option column becomes clear()',
                        new OptionClearWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionClears/Link.php',
                        ],
                    ),
                ];
            }
        };
    }
}
