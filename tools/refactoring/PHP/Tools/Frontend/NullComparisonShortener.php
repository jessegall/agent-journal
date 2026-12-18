<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Frontend;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\Vue\NullComparisonReader;
use Tools\Refactoring\PHP\Support\Vue\ScriptTypeReader;
use Tools\Refactoring\PHP\Support\Vue\VueFile;
use Tools\Refactoring\PHP\Support\Vue\VueTree;

/**
 * Fixes what NullComparisonValidator finds: a condition of a template asks for a value itself where it compared it with null or
 * undefined. A value whose type is not written is left.
 */
final class NullComparisonShortener extends RefactorTool
{

    // ----------[ Steps ]----------

    #[Override]
    protected function steps(): array
    {
        return [
            $this->shortenComparisons(...),
        ];
    }

    private function shortenComparisons(CodebaseTree $tree): void
    {
        $files = VueTree::of($tree);
        $reader = new NullComparisonReader(new ScriptTypeReader($files->writtenCodeOf(...)));

        foreach ($files->paths() as $path) {
            $code = $files->codeOf($path);

            foreach (array_reverse($reader->comparisonsIn(new VueFile($path, $code))) as $comparison) {
                if ($comparison->short === null) {
                    echo "left, its type is not known: {$path}:{$comparison->line}: {$comparison->written}\n";
                } else {
                    $code = substr_replace($code, $comparison->short, $comparison->start, strlen($comparison->written));
                }
            }

            if ($code !== $files->codeOf($path)) {
                $files->write($path, $code);
            }
        }
    }

    // ----------[ Tests ]----------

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
                        'A text, an object and an item of a list are asked for themselves; a number and an unknown value keep their check.',
                        new NullComparisonShortener(),
                        [
                            'tests/Fixtures/RefactorTools/NullComparisons/resources/js/components/list/NoteFacts.vue',
                        ],
                    ),
                ];
            }
        };
    }
}
