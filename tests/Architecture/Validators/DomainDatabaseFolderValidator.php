<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every domain keeps its migrations, factories and seeders in domain/<Name>/database, never in a Database folder inside
 * src. Each fault is the domain's src/Database folder, once however many files it holds.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class DomainDatabaseFolderValidator extends ArchitectureValidator
{
    private const string DATABASE_FILE = '~^(domain/[^/]+/src/Database)/~';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'domain-database-folder:1';
    }

    /**
     * @return non-empty-list<string>
     */
    public function fileNames(): array
    {
        return ['*'];
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [base_path('domain')];
    }

    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);

        return self::regexMatch(self::DATABASE_FILE, $path, $folder) === 1 ? [$folder[1]] : [];
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    public function validate(array $facts): array
    {
        return array_values(array_unique(array_merge([], ...array_values($facts))));
    }

    public function message(): string
    {
        return 'Move it to domain/<Name>/database, as a Laravel project keeps database/ beside app/.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            public function test_a_file_in_the_database_folder_inside_src_gives_that_folder(): void
            {
                $file = ParsedFile::fromCode(base_path('domain/Notes/src/Database/Migrations/Create.php'), '<?php');

                $this->assertSame(['domain/Notes/src/Database'], $this->validator->collect($file));
            }

            public function test_a_file_in_the_database_folder_beside_src_is_kept(): void
            {
                $file = ParsedFile::fromCode(base_path('domain/Notes/database/migrations/Create.php'), '<?php');

                $this->assertSame([], $this->validator->collect($file));
            }

            public function test_a_folder_is_one_fault_however_many_files_it_holds(): void
            {
                $facts = [
                    'domain/Notes/src/Database/One.php' => ['domain/Notes/src/Database'],
                    'domain/Notes/src/Database/Two.php' => ['domain/Notes/src/Database'],
                    'domain/Tasks/src/Database/One.php' => ['domain/Tasks/src/Database'],
                ];

                $found = $this->validator->validate($facts);

                $this->assertSame(['domain/Notes/src/Database', 'domain/Tasks/src/Database'], $found);
            }
        };
    }
}
