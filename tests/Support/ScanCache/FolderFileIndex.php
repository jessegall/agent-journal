<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

/**
 * The files of the folders the architecture rules read, each folder walked once a process. A folder below one of the
 * project's own takes its files from the walk of that one.
 */
final class FolderFileIndex
{
    /**
     * The folders that hold nearly every file a rule reads, which many rules name parts of.
     */
    private const array CODE_FOLDERS = ['app', 'domain', 'resources', 'tests', 'tools'];

    /**
     * Every file of each walked folder, by the folder.
     *
     * @var array<string, list<string>>
     */
    private static array $files = [];

    /**
     * The files under the folder whose base name matches one of the patterns, as DomainFileReader gives them.
     *
     * @param  string  $folder
     * @param  non-empty-list<string>  $patterns
     * @return list<string>
     */
    public static function matching(string $folder, array $patterns): array
    {
        return DomainFileReader::namedLikeAny(self::filesIn($folder), $patterns);
    }

    /**
     * The PHP files written by hand under the folders, in one order for all of them together.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function phpFilesIn(array $folders): array
    {
        $files = array_merge(...array_map(self::matching(?, ['*.php']), $folders));

        sort($files);

        return $files;
    }

    /**
     * Every file under the folder, whatever its extension; none for a folder that is not there.
     *
     * @param  string  $folder
     * @return list<string>
     */
    public static function filesIn(string $folder): array
    {
        $folder = rtrim($folder, '/');
        $codeFolder = self::codeFolderOf($folder);

        if ($codeFolder === $folder) {
            return self::$files[$folder] ??= is_dir($folder) ? DomainFileReader::allIn($folder) : [];
        }

        return self::$files[$folder] ??= array_values(
            array_filter(self::filesIn($codeFolder), str_starts_with(?, $folder.'/')),
        );
    }

    /**
     * The folder of the project's own code the folder lies in, or the folder itself when it lies in none. One written
     * with dots, such as Fixtures/., is walked itself, as its files are named that way too.
     */
    private static function codeFolderOf(string $folder): string
    {
        if (preg_match('#/\.{0,2}(/|$)#', $folder) === 1) {
            return $folder;
        }

        foreach (array_map(base_path(...), self::CODE_FOLDERS) as $codeFolder) {
            if (str_starts_with($folder, $codeFolder.'/')) {
                return $codeFolder;
            }
        }

        return $folder;
    }
}
