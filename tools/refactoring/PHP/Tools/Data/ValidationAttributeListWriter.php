<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\ValidationAttributeListValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what ValidationAttributeListValidator finds: puts the validation attributes of a property in one list and each
 * other attribute in a list of its own. Takes no arguments.
 */
final class ValidationAttributeListWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->regroupAttributes(...),
        ];
    }

    /**
     * Gives each property and promoted parameter of a value class the attribute lists it should have.
     */
    private function regroupAttributes(CodebaseTree $tree): void
    {
        foreach ($tree->files('extends') as $file) {
            $regroupings = ValidationAttributeListValidator::regroupingsIn($file->statements);

            foreach ($regroupings as $regrouping) {
                $regrouping['holder']->attrGroups = $regrouping['groups'];
            }

            if ($regroupings !== []) {
                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: the validation attributes of a property stand in one list and every other attribute outside it.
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
                        'the validation attributes of a property stand in one list and every other attribute outside it',
                        new ValidationAttributeListWriter(),
                        [
                            'tests/Fixtures/RefactorTools/ValidationAttributeLists/ProfileData.php',
                        ],
                    ),
                ];
            }
        };
    }
}
