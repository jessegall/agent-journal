<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\ScanCache;

use App\Deprecated\Skills\Navigation\Exceptions\FolderClosed;
use App\Deprecated\Support\Files\Dtos\Depth;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\FolderWalker;
use App\Deprecated\Support\Files\RootFolderPathReader;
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
     * Every file under a folder, at any depth, as the file system describes it.
     *
     * @return list<SplFileInfo>
     */
    public static function filesUnder(string $folder): array
    {
        $roots = app(RootFolderPathReader::class);

        foreach ($roots->available() as $rootFolder) {
            $root = $roots->root($rootFolder);

            if ($folder === $root || str_starts_with($folder, $root.'/')) {
                return self::walked($rootFolder, $root, substr($folder, strlen($root) + 1));
            }
        }

        return self::unwalked($folder);
    }

    /**
     * The files the project's folder walker lists under a folder of a root folder: links are never entered or listed,
     * and closed folders such as .git, vendor and node_modules are left out, a closed folder asked for itself too.
     *
     * @return list<SplFileInfo>
     */
    private static function walked(RootFolder $rootFolder, string $root, string $relative): array
    {
        $folder = FilePath::in($rootFolder, $relative);

        try {
            $entries = app(FolderWalker::class)->walk($folder, Depth::levels(Depth::LEVEL_LIMIT), '*');
        } catch (FolderClosed) {
            return [];
        }

        $files = [];

        foreach ($entries->entries as $entry) {
            if ($entry->isFile()) {
                $files[] = new SplFileInfo($root.'/'.$entry->path->relative);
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
