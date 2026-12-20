<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\ShippedMigrationList;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Adds each new migration to the list of shipped ones, with the digest of its code. A migration the list already names
 * is left as it is, so ShippedMigrationValidator still finds one that changed.
 */
final class MigrationLister extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * @param  Option<string>  $list  the path of the list; none for the project's
     */
    public function __construct(private readonly Option $list = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->addNewMigrations(...)];
    }

    /**
     * Writes the list with every migration of the tree it does not name yet.
     */
    private function addNewMigrations(CodebaseTree $tree): void
    {
        $projectList = dirname(__DIR__, 5).'/'.ShippedMigrationList::PATH;
        $file = $tree->textFile($this->list->getOrElse($projectList));
        $listed = ShippedMigrationList::fromText($file->committedCode());

        foreach ($tree->files(['Migration', 'BlankTextMigration']) as $migration) {
            if (ShippedMigrationList::isMigration($migration->path)) {
                $listed = $listed->with($migration->path, $migration->committedCode());
            }
        }

        $written = $listed->text();

        if ($written !== $file->committedCode()) {
            $file->rewriteText($written);
        }
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                $folder = 'tests/Fixtures/RefactorTools/MigrationLister';
                $list = "{$folder}/shipped-migrations.txt";

                return [
                    new ToolFixtureCase(
                        'a new migration is listed and one that changed keeps the digest it was shipped with',
                        new MigrationLister(new Some(base_path($list))),
                        [
                            "{$folder}/migrations/2026_01_01_000000_create_lamps.php",
                            "{$folder}/migrations/2026_01_02_000000_create_chairs.php",
                            $list,
                        ],
                    ),
                ];
            }
        };
    }
}
