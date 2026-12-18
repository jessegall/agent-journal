<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\JournalBaseValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what JournalBaseValidator finds: each class on Spatie's Data, Dto or Resource extends the journal's base for
 * it instead.
 */
final class JournalBaseSwitcher extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->switchBases(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function switchBases(CodebaseTree $tree): void
    {
        foreach ($tree->files('Spatie') as $file) {
            foreach (JournalBaseValidator::onSpatieBasesIn($file->statements) as [$class]) {
                if ($class->extends === null) {
                    continue;
                }

                $spatie = $class->extends->getAttribute('resolvedName', $class->extends)->toString();
                $journal = JournalBaseValidator::BASES[$spatie];

                $file->import($journal);

                $class->extends = new Name(substr(strrchr($journal, '\\') ?: $journal, 1));

                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool's fixtures: each class on a Spatie base moves to the journal's base.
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
                        'each class on Spatie\'s Data, Dto or Resource moves to the journal\'s base',
                        new JournalBaseSwitcher(),
                        [
                            'tests/Fixtures/RefactorTools/JournalBases/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
