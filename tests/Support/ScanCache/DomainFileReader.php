<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The PHP files of a set of folders, and every name they use.
 */
final class DomainFileReader
{
    /**
     * The code folder of every domain, domain/<Name>/src; a domain's tests beside it are not domain code.
     *
     * @return list<string>
     */
    public static function domainCode(): array
    {
        return glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: [];
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        $files = array_merge(...array_map(self::allIn(...), array_values(array_filter($folders, is_dir(...)))));
        $files = array_filter($files, self::isHandWrittenPhp(...));
        sort($files);

        return $files;
    }

    /**
     * The relation API files under the folders, which tools/refactoring/relation-traits.php writes.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function generatedIn(array $folders): array
    {
        $files = array_merge(...array_map(self::allIn(...), array_values(array_filter($folders, is_dir(...)))));

        return array_values(array_filter($files, self::isGeneratedPhp(...)));
    }

    private static function isGeneratedPhp(string $file): bool
    {
        return pathinfo($file, PATHINFO_EXTENSION) === 'php' && str_contains($file, '/Models/Concerns/Api/');
    }

    /**
     * Whether the file is PHP written by hand: the relation API that tools/refactoring/relation-traits.php writes into
     * Models/Concerns/Api is left to PHPStan alone.
     */
    public static function isHandWrittenPhp(string $file): bool
    {
        return pathinfo($file, PATHINFO_EXTENSION) === 'php' && ! str_contains($file, '/Models/Concerns/Api/');
    }

    /**
     * Every file of a folder, whatever its extension.
     *
     * @return list<string>
     */
    public static function allIn(string $folder): array
    {
        $files = [];

        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS),
        ) as $entry) {
            if ($entry instanceof SplFileInfo && $entry->isFile()) {
                $files[] = $entry->getPathname();
            }
        }

        sort($files);

        return $files;
    }
}
