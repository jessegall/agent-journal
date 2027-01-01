<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use App\Engine\Updates\Attributes\HoldsRequests;
use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use App\Engine\Updates\Enums\MigrationVerdict;
use App\Engine\Updates\MigrationCompatibility;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ShippedMigrationList;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The new migrations that would make the pages wait while they run, without saying that this is meant. Each fault is
 * "<path>: <what is wrong>".
 *
 * @extends CodeValidator<string>
 */
final readonly class MigrationBesideOldVersionValidator extends CodeValidator
{
    /**
     * The newest migration of the last pushed version: only the ones named after it are judged.
     */
    private const string LAST_PUSHED = '2027_03_30_100000_keep_whether_a_start_was_asked_by_hand.php';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'migrations-beside-old-version:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('database/migrations'),
            base_path('app/Engine'),
            ...self::domainFolders('database/migrations'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('app/Engine/Updates/MigrationCompatibility.php'),
            base_path('app/Engine/Updates/Enums/MigrationVerdict.php'),
            base_path('tests/Architecture/Support/ShippedMigrationList.php'),
        ];
    }

    /**
     * A migration stays judged once it is listed: a builder lists it before the commit is checked.
     */
    #[Override]
    public function judgesShippedMigrations(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        if (! ShippedMigrationList::isMigration($path) || strcmp(basename($path), self::LAST_PUSHED) <= 0) {
            return [];
        }

        return match (new MigrationCompatibility()->verdictOf($file->statements)) {
            MigrationVerdict::RunsBeside, MigrationVerdict::HoldsByChoice => [],
            MigrationVerdict::NotShown => ["{$path}: the pages wait while it runs"],
            MigrationVerdict::WritesAValue => [
                "{$path}: writes a value into a column that is there already. "
                    .'Does the installed version know that value?',
            ],
        };
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        $beside = class_basename(RunsBesideOldVersion::class);
        $holds = class_basename(HoldsRequests::class);

        return "Change it to run beside the installed version, or mark it #[{$beside}('why')]. "
            ."One that must hold the pages is marked #[{$holds}('why')]. "
            .'A new value is written in a later update than the code that knows it.';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            private const string FOLDER = 'tests/Fixtures/MigrationsBesideOldVersion/migrations';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $folder = self::FOLDER;
                $overtaken = "{$folder}/2028_01_05_100000_close_overtaken_plugin_proposals.php";
                $marked = "{$folder}/2028_02_01_000000_rewrite_statuses_and_say_it_is_safe.php";
                $dropped = "{$folder}/2028_02_02_000000_drop_a_column.php";
                $written = 'writes a value into a column that is there already. '
                    .'Does the installed version know that value?';

                return [
                    new FixtureCase(
                        'a written value is found, marked or not, as is a change that holds the pages',
                        [$overtaken, $marked, $dropped],
                        [
                            "{$overtaken}: {$written}",
                            "{$marked}: {$written}",
                            "{$dropped}: the pages wait while it runs",
                        ],
                    ),
                    new FixtureCase(
                        'a held one that says so, one plainly safe and one from before the last pushed version pass',
                        [
                            "{$folder}/2027_01_01_000000_drop_a_column_long_ago.php",
                            "{$folder}/2028_02_03_000000_drop_a_column_and_say_why.php",
                            "{$folder}/2028_02_04_000000_add_columns_that_need_no_mark.php",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
