<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\OptionImportValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Switches each import of the library's Option, Some or None to the engine's own class of that name, also where a doc
 * comment writes it in full.
 */
final class OptionImportSwitcher extends RefactorTool
{
    /**
     * The words of the files that import the library.
     */
    private const array MENTIONS = [
        'PhpOption\\',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->switchImports(...),
        ];
    }

    /**
     * Points each import of the library's class at the engine's.
     */
    private function switchImports(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach (OptionImportValidator::libraryImportsIn($file->statements) as $item) {
                $engineClass = OptionImportValidator::ENGINE_CLASSES[$item->name->toString()];

                $item->name = new Name($engineClass, $item->name->getAttributes());

                $file->markChanged();
            }

            foreach (OptionImportValidator::documentedLibraryNamesIn($file->statements) as $statement) {
                $document = $statement->getDocComment();

                $statement->setDocComment(new Doc(OptionImportValidator::switchedDocumentOf($document->getText()), $document->getStartLine()));

                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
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
                        'the library\'s Option, Some and None imported become the engine\'s',
                        new OptionImportSwitcher(),
                        [
                            'tests/Fixtures/RefactorTools/OptionImports/Lamp.php',
                        ],
                    ),
                ];
            }
        };
    }
}
