<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\NullAttributeReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what NullAttributeValidator finds: null in a model's $attributes becomes Option::NONE, with its import. Run as
 * php tools/refactor none-attributes [--apply].
 */
final class NoneAttributeWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a default.
     */
    private const array MENTIONS = [
        '$attributes',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeNone(...),
        ];
    }

    /**
     * Writes Option::NONE in place of each null default.
     */
    private function writeNone(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (NullAttributeReader::itemsOf($class) as $item) {
                    $item->value = new ClassConstFetch(new Name('Option'), 'NONE');

                    $file->import(Option::class);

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
                        'null in $attributes becomes Option::NONE',
                        new NoneAttributeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/NoneAttributes/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
