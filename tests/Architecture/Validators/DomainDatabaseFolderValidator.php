<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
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
}
