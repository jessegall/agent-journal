<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Str;
use Tests\Architecture\Validators\Architecture\TableScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;

/**
 * The words in the names of a package's domains, models and tables, which are free to use within that package.
 */
final class ExtensionNameWords
{
    /**
     * Each word of those names, in the singular and the plural.
     *
     * @param  string  $folder
     * @return list<string>
     */
    public static function of(string $folder): array
    {
        $files = DomainFileReader::extensionFiles($folder);
        $names = [...self::domainNames($files), ...self::modelNames($files), ...self::tableNames($files)];
        $words = array_merge([], ...array_map(NameWordSplitter::of(...), $names));

        return array_values(array_unique(array_merge([], ...array_map(self::formsOf(...), $words))));
    }

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function domainNames(array $files): array
    {
        $declarations = array_filter($files, static fn (string $file): bool => str_ends_with($file, 'Domain.php'));

        return array_values(array_map(
            static fn (string $file): string => basename($file, 'Domain.php'),
            $declarations,
        ));
    }

    /**
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function modelNames(array $files): array
    {
        $models = array_filter($files, static fn (string $file): bool => str_contains($file, '/src/Models/'));

        return array_values(array_map(static fn (string $file): string => basename($file, '.php'), $models));
    }

    /**
     * The names of the tables the package's migrations make.
     *
     * @param  list<string>  $files
     * @return list<string>
     */
    private static function tableNames(array $files): array
    {
        $migrations = array_values(array_filter(
            $files,
            static fn (string $file): bool => str_contains($file, '/database/migrations/'),
        ));
        $uses = array_merge([], ...array_values(ScanCache::walkScoped([new TableScan()], [$migrations])[0]));
        $made = array_filter($uses, static fn (TableUse $use): bool => $use->type === TableType::Create);

        return array_values(array_map(static fn (TableUse $use): string => $use->table, $made));
    }

    /**
     * @return list<string>
     */
    private static function formsOf(string $word): array
    {
        return [$word, Str::singular($word), Str::plural($word)];
    }
}
