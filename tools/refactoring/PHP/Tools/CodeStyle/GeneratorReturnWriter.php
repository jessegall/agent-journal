<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Generator;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\GeneratorReturnValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Gives each method that yields the return type Generator, and its doc comment's iterable<X> the tag Generator<mixed, X>.
 * Takes no arguments.
 */
final class GeneratorReturnWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->typeGenerators(...),
        ];
    }

    /**
     * Sets Generator as the return type of every yielding method that declares another, and imports it.
     */
    private function typeGenerators(CodebaseTree $tree): void
    {
        foreach ($tree->files(['yield']) as $file) {
            $methods = array_filter($file->nodesOf(ClassMethod::class), GeneratorReturnValidator::yieldsWithWrongType(...));

            foreach ($methods as $method) {
                $method->returnType = new Name('Generator');

                self::retagReturn($method);
            }

            if ($methods !== []) {
                $file->import(Generator::class);

                $file->markChanged();
            }
        }
    }

    /**
     * Turns the @return iterable of the method's doc comment into Generator, keeping what it gives.
     */
    private static function retagReturn(ClassMethod $method): void
    {
        $comment = $method->getDocComment();

        if ($comment === null) {
            return;
        }

        $text = $comment->getText();
        $withKeys = preg_replace('/@return\s+iterable<([^,<>]+),\s*/', '@return Generator<$1, ', $text) ?? $text;
        $withValues = preg_replace('/@return\s+iterable<(?![^<>]*,)/', '@return Generator<mixed, ', $withKeys) ?? $withKeys;
        $retagged = preg_replace('/@return\s+iterable\b(?!<)/', '@return Generator', $withValues) ?? $withValues;

        if ($retagged !== $text) {
            $method->setDocComment(new Doc($retagged));
        }
    }

    // ----------[ Tests ]----------

    /**
     * A yielding method typed iterable or untyped becomes Generator, with its tag; any other method stays as it is.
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
                        'A method that yields returns Generator.',
                        new GeneratorReturnWriter(),
                        [
                            'tests/Fixtures/RefactorTools/GeneratorReturns/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
