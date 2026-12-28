<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FolderFileIndex;

/**
 * The Models folders of app and every domain, and the PHP files in them.
 */
final class ModelFileList
{
    /**
     * @var list<string>|null
     */
    private static array|null $files = null;

    private static string|null $digest = null;

    /**
     * @param  string  $projectRoot
     * @return list<string>
     */
    public static function folders(string $projectRoot): array
    {
        return [
            ...DomainFileReader::foldersMatching("{$projectRoot}/app/Models"),
            ...DomainFileReader::foldersMatching("{$projectRoot}/app/Engine/*/Models"),
            ...DomainFileReader::foldersMatching("{$projectRoot}/app/Engine/*/*/Models"),
            ...DomainFileReader::foldersMatching("{$projectRoot}/domain/Core/*/src/Models"),
            ...DomainFileReader::foldersMatching("{$projectRoot}/domain/*/src/Models"),
        ];
    }

    /**
     * One digest of the contents of every model file, so a cache keyed on it is dropped when any model changes.
     */
    public static function digest(): string
    {
        return self::$digest ??= sha1(implode('', array_map(sha1_file(...), self::all())));
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return self::$files ??= FolderFileIndex::phpFilesIn(self::folders(base_path()));
    }
}
