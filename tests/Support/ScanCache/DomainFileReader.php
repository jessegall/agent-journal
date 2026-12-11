<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The PHP files of a set of folders, and every name they use.
 */
final class DomainFileReader
{
    /**
     * The project's folders no walk enters: other checkouts, git's own, the libraries and the private storage.
     */
    private const array CLOSED_FOLDERS = [
        '.journal/worktrees',
        '.git',
        'vendor',
        'node_modules',
        'storage/app/private',
    ];

    /**
     * The code folder of every domain, domain/<Name>/src; a domain's tests beside it are not domain code.
     *
     * @return list<string>
     */
    public static function domainCode(): array
    {
        return self::domainFolders('src');
    }

    /**
     * The folder of that path inside every domain that has one, such as domain/<Name>/tests for tests.
     *
     * @return list<string>
     */
    public static function domainFolders(string $inside): array
    {
        return self::foldersMatching(base_path("domain/*/{$inside}"));
    }

    /**
     * The files and folders the pattern matches, in name order.
     *
     * @return list<string>
     */
    public static function pathsMatching(string $pattern): array
    {
        return glob($pattern) ?: [];
    }

    /**
     * The folders the pattern matches, in name order.
     *
     * @return list<string>
     */
    public static function foldersMatching(string $pattern): array
    {
        return glob($pattern, GLOB_ONLYDIR) ?: [];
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
     * The files under the folders whose base name matches one of the patterns, such as *.sh or Dockerfile; PHP is
     * read through in(), which leaves out the generated relation API.
     *
     * @param  list<string>  $folders
     * @param  non-empty-list<string>  $patterns
     * @return list<string>
     */
    public static function matching(array $folders, array $patterns): array
    {
        if ($patterns === ['*.php']) {
            return self::in($folders);
        }

        $files = array_merge(...array_map(self::allIn(...), array_values(array_filter($folders, is_dir(...)))));
        $matching = [];

        foreach ($files as $file) {
            if (self::isNamedLike($file, $patterns)) {
                $matching[] = $file;
            }
        }

        return $matching;
    }

    /**
     * @param  list<string>  $patterns
     * @return bool
     */
    private static function isNamedLike(string $file, array $patterns): bool
    {
        $name = basename($file);

        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $name)) {
                return true;
            }
        }

        return false;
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
        $files = array_map(fn (SplFileInfo $file) => $file->getPathname(), self::filesUnder($folder));
        sort($files);

        return $files;
    }

    /**
     * Every file under a folder, at any depth, as the file system describes it: inside the project, links are never
     * entered or listed and the closed folders are left out, a closed folder asked for itself too.
     *
     * @return list<SplFileInfo>
     */
    public static function filesUnder(string $folder): array
    {
        $root = base_path();
        $isInProject = $folder === $root || str_starts_with($folder, $root.'/');

        if (! $isInProject) {
            return self::unwalked($folder);
        }

        $relative = ltrim(substr($folder, strlen($root)), '/');

        if (self::isClosed($relative)) {
            return [];
        }

        return self::walked($root, $folder);
    }

    /**
     * Whether the path, relative to the project, lies in a closed folder.
     */
    private static function isClosed(string $relative): bool
    {
        foreach (self::CLOSED_FOLDERS as $closed) {
            if ($relative === $closed || str_starts_with($relative, $closed.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * The files under a folder of the project, leaving out links and the closed folders.
     *
     * @return list<SplFileInfo>
     */
    private static function walked(string $root, string $folder): array
    {
        $directory = new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS);
        $open = new RecursiveCallbackFilterIterator($directory, static function (SplFileInfo $entry) use ($root): bool {
            $relative = substr($entry->getPathname(), strlen($root) + 1);

            return ! $entry->isLink() && ! self::isClosed($relative);
        });
        $files = [];

        foreach (new RecursiveIteratorIterator($open) as $entry) {
            if ($entry instanceof SplFileInfo && $entry->isFile()) {
                $files[] = $entry;
            }
        }

        return $files;
    }

    /**
     * The files under a folder outside every root folder, such as a test's temporary copy, links left out.
     *
     * @return list<SplFileInfo>
     */
    private static function unwalked(string $folder): array
    {
        $files = [];

        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS),
        ) as $entry) {
            if ($entry instanceof SplFileInfo && $entry->isFile() && ! $entry->isLink()) {
                $files[] = $entry;
            }
        }

        return $files;
    }
}
