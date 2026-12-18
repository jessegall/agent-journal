<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Stmt\Class_;
use RuntimeException;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Support\ModelSectionReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what ModelSectionValidator finds: sorts a model's methods into their sections. A model with a member below its
 * first method stays as its author left it, and a file an earlier tool of the run changed is left for the next run.
 */
final class ModelSectionSorter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->sortModels(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function sortModels(CodebaseTree $tree): void
    {
        foreach ($tree->files('Model') as $file) {
            if ($file->committedCode() !== $file->code) {
                continue;
            }

            $models = array_values(array_filter($file->nodesOf(Class_::class), ModelClassReader::isModel(...)));

            if ($models === []) {
                continue;
            }

            try {
                $file->rewriteText(ModelSectionReader::sorted($file->code, $models[0]));
            } catch (RuntimeException $refusal) {
                fwrite(STDERR, "by hand: {$file->path}: {$refusal->getMessage()}\n");
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: a model's methods are sorted into their sections.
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
                        'a model\'s methods are sorted into their sections',
                        new ModelSectionSorter(),
                        [
                            'tests/Fixtures/RefactorTools/ModelSections/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
