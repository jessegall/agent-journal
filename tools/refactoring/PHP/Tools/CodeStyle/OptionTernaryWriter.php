<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node\Expr\Ternary;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\OptionTernaryReader;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\OptionNodeBuilder;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what OptionTernaryValidator finds: a ternary between a Some and a None becomes Option::fromValue() or
 * Option::when(). Run it with php tools/refactor option-ternaries [--apply].
 */
final class OptionTernaryWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeMakers(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Writes the maker in place of each ternary between a Some and a None.
     */
    private function writeMakers(CodebaseTree $tree): void
    {
        foreach ($tree->files(['None']) as $file) {
            foreach ($file->findInstances(Ternary::class, OptionTernaryReader::isOptionTernary(...)) as $ternary) {
                $file->replace($ternary, OptionNodeBuilder::optionOfTernary($ternary));

                $file->import(Option::class);
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixture: each shape of the ternary becomes its maker.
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
                        'a ternary between a Some and a None becomes the maker its condition asks for',
                        new OptionTernaryWriter(),
                        [
                            'tests/Fixtures/RefactorTools/OptionTernaries/Desk.php',
                        ],
                    ),
                ];
            }
        };
    }
}
