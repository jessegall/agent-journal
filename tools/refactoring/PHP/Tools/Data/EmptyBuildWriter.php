<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\EmptyBuildValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what EmptyBuildValidator finds: a data class, DTO or resource built from an empty array is built with from()
 * without an argument.
 */
final class EmptyBuildWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->dropEmptyArrays(...)];
    }

    /**
     * Leaves the empty array out of each from() that is given nothing else.
     */
    private function dropEmptyArrays(CodebaseTree $tree): void
    {
        foreach ($tree->files('::from([])') as $file) {
            foreach (EmptyBuildValidator::buildsIn($file->statements) as $build) {
                $build->args = [];

                $file->markChanged();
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
                        'the empty array is left out of from() on data classes; values and other classes stay',
                        new EmptyBuildWriter(),
                        [
                            'tests/Fixtures/RefactorTools/EmptyBuilds/LampBox.php',
                            'tests/Fixtures/RefactorTools/EmptyBuilds/LampData.php',
                            'tests/Fixtures/RefactorTools/EmptyBuilds/LampInput.php',
                            'tests/Fixtures/RefactorTools/EmptyBuilds/LampResource.php',
                            'tests/Fixtures/RefactorTools/EmptyBuilds/LampShop.php',
                        ],
                    ),
                ];
            }
        };
    }
}
