<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ArrayLayoutPlan;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what ArrayLineValidator finds: lays each array out as ArrayLayoutPlan says. A file an earlier tool of the run
 * changed is left for the next run.
 */
final class ArrayLineWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->layOutArrays(...)];
    }

    /**
     * Lays out the arrays of every file but a language file, which has one text on each line.
     *
     * @param  CodebaseTree  $tree
     * @return void
     */
    #[AllowsEveryFile('it lays out every PHP file')]
    private function layOutArrays(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $isLanguageFile = str_contains("/{$file->path}", '/lang/');

            if ($isLanguageFile || $file->hasNewCode()) {
                continue;
            }

            $code = $file->code;
            $edits = ArrayLayoutPlan::editsFor($code, $file->statements);

            usort($edits, static fn (array $first, array $second): int => $second['start'] <=> $first['start']);

            foreach ($edits as $edit) {
                $code = substr($code, 0, $edit['start']).$edit['text'].substr($code, $edit['end']);
            }

            $file->rewriteText($code);
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: every array is laid out, nested ones too.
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
                        'an array with keys opens at every level, a list of values joins its line, and one that is too long opens',
                        new ArrayLineWriter(),
                        ['tests/Fixtures/RefactorTools/ArrayLines/Lists.php'],
                    ),
                    new ToolFixtureCase(
                        'a language file keeps one text on each line',
                        new ArrayLineWriter(),
                        ['tests/Fixtures/RefactorTools/ArrayLines/lang/en/crates.php'],
                    ),
                ];
            }
        };
    }
}
