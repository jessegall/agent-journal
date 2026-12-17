<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\WrappedOptionValueValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what WrappedOptionValueValidator finds: a value wrapped in new Some(...) or Option::fromValue(...) and given to
 * an Option column or a Data's input becomes the plain value, and None::create() becomes null. Takes no arguments.
 */
final class OptionValueWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->unwrapValues(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Puts the plain value in the place of every wrap the rule finds in the tree.
     */
    private function unwrapValues(CodebaseTree $tree): void
    {
        foreach ($tree->files(['PhpOption']) as $file) {
            $classes = $file->nodesOf(Class_::class);

            foreach (WrappedOptionValueValidator::wrapsIn($classes) as $wraps) {
                foreach ($wraps as $wrap) {
                    $plain = WrappedOptionValueValidator::plainValueOf($wrap) ?? new ConstFetch(new Name('null'));

                    $file->replace($wrap, $plain);
                }
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * A wrapped value given to an Option column or a Data's input becomes plain, and None becomes null.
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
                        'A wrap set on an Option column or put in a Data input becomes plain; a returned wrap and a plain column stay.',
                        new OptionValueWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionValues/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
