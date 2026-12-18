<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Node\Stmt\Class_;
use RuntimeException;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\StateSectionReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what StateSectionValidator finds: sorts each actor state's methods into their sections. A state with a member
 * below its first method stays as written, and a file an earlier tool of the run changed is left for the next run.
 */
final class StateSectionSorter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->sortStates(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function sortStates(CodebaseTree $tree): void
    {
        foreach ($tree->files('#[State(') as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $states = array_values(array_filter($file->nodesOf(Class_::class), StateSectionReader::isState(...)));

            if ($states === [] || StateSectionReader::faultsOf($states[0]) === []) {
                continue;
            }

            try {
                $file->rewriteText(StateSectionReader::sorted($file->code, $states[0]));
            } catch (RuntimeException) {
                continue;
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a state's methods are sorted into their sections.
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
                        'a state\'s methods are sorted into their sections',
                        new StateSectionSorter(),
                        [
                            'tests/Fixtures/RefactorTools/StateSections/ShelfState.php',
                        ],
                    ),
                ];
            }
        };
    }
}
