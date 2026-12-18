<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Casts\OptionCast;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what OptionCastNameValidator finds: Option or OptionCast in a model's casts() becomes ClearableOption, with
 * its import. Run as php tools/refactor option-cast-names [--apply].
 */
final class OptionCastNameWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a cast.
     */
    private const array MENTIONS = [
        'Option::',
        'OptionCast::',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->nameOption(...),
            new UnusedImportDropper(),
        ];
    }

    /**
     * Names Option in place of OptionCast in every casts().
     */
    private function nameOption(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $method = $class->getMethod('casts');

                if ($method === null) {
                    continue;
                }

                foreach (new NodeFinder()->findInstanceOf($method->stmts ?? [], Expr::class) as $fetch) {
                    if (! self::isOptionCast($fetch)) {
                        continue;
                    }

                    $fetch->class = new Name('ClearableOption');

                    $file->import(ClearableOption::class);

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Whether the node is OptionCast::class, Option::class or Option::asCast(...).
     *
     * @param  mixed  $node
     * @return bool
     *
     * @phpstan-assert-if-true ClassConstFetch|StaticCall $node
     */
    private static function isOptionCast(mixed $node): bool
    {
        $isCast = $node instanceof ClassConstFetch || $node instanceof StaticCall;

        return $isCast && $node->class instanceof Name
            && in_array(CodebaseTree::resolvedNameOf($node->class), [OptionCast::class, Option::class], true);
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
                        'Option and OptionCast in casts() become ClearableOption',
                        new OptionCastNameWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionCastNames/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
