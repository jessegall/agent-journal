<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ShippedMigrationList;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The migrations that changed, went or got another name after they were shipped, and the new ones the list of shipped
 * migrations does not name yet. Each fault is "<path>: <what is wrong>".
 *
 * @extends CodeValidator<array{path: string, digest: string, list: string}>
 */
final readonly class ShippedMigrationValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'shipped-migrations:1';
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
            base_path(ShippedMigrationList::PATH),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $isList = basename($path) === basename(ShippedMigrationList::PATH);

        if (! $isList && ! ShippedMigrationList::isMigration($path)) {
            return [];
        }

        return [
            [
                'path' => $isList ? '' : $path,
                'digest' => $isList ? '' : sha1($file->code),
                'list' => $isList ? $file->code : '',
            ],
        ];
    }

    /**
     * The faults of every migration against the list.
     *
     * @param  array<string, list<array{path: string, digest: string, list: string}>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $found = array_merge([], ...array_values($facts));
        $digests = array_filter(array_column($found, 'digest', 'path'));
        $lists = array_column($found, 'list');

        return ShippedMigrationList::fromText(implode('', $lists))->faultsOf($digests);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A server never runs a migration twice, so a shipped one is never edited, renamed or deleted: bring it back as it '
            .'was and write a new one. List a new one right before its commit: php tools/refactor list-migrations --apply.';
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
            /**
             * The folder.
             */
            private const string FOLDER = 'tests/Fixtures/ShippedMigrations';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $migrations = self::FOLDER.'/migrations';

                return [
                    new FixtureCase(
                        'a migration that changed, one that is new and one that is gone are found; one as it was shipped is not',
                        [
                            "{$migrations}/2026_01_01_000000_create_lamps.php",
                            "{$migrations}/2026_01_02_000000_create_chairs.php",
                            "{$migrations}/2026_01_03_000000_create_tables.php",
                            self::FOLDER.'/shipped-migrations.txt',
                        ],
                        [
                            "{$migrations}/2026_01_02_000000_create_chairs.php: changed after it was shipped",
                            "{$migrations}/2026_01_03_000000_create_tables.php: is not listed yet",
                            '2026_01_04_000000_create_shelves.php: is gone or has another name',
                        ],
                    ),
                ];
            }
        };
    }
}
