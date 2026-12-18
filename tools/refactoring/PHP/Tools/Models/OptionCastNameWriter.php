<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Casts\OptionCast;
use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what OptionCastNameValidator finds: OptionCast::class in a model's casts() becomes Option::class, with its
 * import. Run as php tools/refactor option-cast-names [--apply].
 */
final class OptionCastNameWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a cast.
     */
    private const array MENTIONS = [
        'OptionCast::class',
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
            foreach ($file->nodesOf(ClassMethod::class) as $method) {
                if ($method->name->toString() !== 'casts') {
                    continue;
                }

                foreach ($file::findIn($method->stmts ?? [], self::isOptionCast(...)) as $fetch) {
                    $fetch->class = new Name('Option');

                    $file->import(Option::class);

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Whether the node is OptionCast::class.
     *
     * @phpstan-assert-if-true ClassConstFetch $node
     */
    private static function isOptionCast(mixed $node): bool
    {
        return $node instanceof ClassConstFetch && $node->class instanceof Name
            && CodebaseTree::resolvedNameOf($node->class) === OptionCast::class;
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
                        'OptionCast in casts() becomes Option::class',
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
