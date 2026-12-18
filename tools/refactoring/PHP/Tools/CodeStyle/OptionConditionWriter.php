<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\SureOptionFilter;
use Tests\Architecture\Support\SureOptionFilterReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what SureOptionFilterValidator finds: each such return becomes an if that returns Some of the value, followed
 * by a return of None. Run as php tools/refactor option-conditions [--apply].
 */
final class OptionConditionWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a return.
     */
    private const array MENTIONS = [
        '->filter',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeConditions(...),
        ];
    }

    /**
     * Rewrites every such return as an if.
     */
    private function writeConditions(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach (SureOptionFilterReader::filtersIn($file->statements) as $filter) {
                self::writeCondition($file, $filter);
            }
        }
    }

    /**
     * Puts the if and the return of None in the place of the return.
     */
    private static function writeCondition(TreeFile $file, SureOptionFilter $filter): void
    {
        $parent = $filter->statement->getAttribute('parent');
        $position = array_search($filter->statement, array_values($parent->stmts), true);

        if ($position === false) {
            return;
        }

        $condition = $filter->isNegated ? new BooleanNot($filter->condition) : $filter->condition;
        $some = new Return_(new New_(new Name('Some'), [new Arg($filter->value)]));
        $none = new Return_(new New_(new Name('None')));

        array_splice($parent->stmts, $position, 1, [new If_($condition, ['stmts' => [$some]]), $none]);

        $file->import(Some::class);
        $file->import(None::class);

        $file->markChanged();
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
                        'a sure value filtered by a condition that never reads it becomes an if',
                        new OptionConditionWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionConditions/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
