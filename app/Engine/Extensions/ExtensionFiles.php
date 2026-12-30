<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Exceptions\ExtensionFilesUnreadable;

/**
 * The files of an extension as they are kept with a version: packed into one text, and their digest.
 */
final class ExtensionFiles
{
    /**
     * The files as one gzipped text in base64.
     *
     * @param  array<string, string>  $files  the contents of each file by its path
     * @return string
     */
    public static function pack(array $files): string
    {
        $encoded = json_encode(array_map(base64_encode(...), $files), JSON_THROW_ON_ERROR);

        return base64_encode((string) gzencode($encoded));
    }

    /**
     * The files of a packed text.
     *
     * @param  string  $packed
     * @return array<string, string>
     */
    public static function unpack(string $packed): array
    {
        $encoded = gzdecode((string) base64_decode($packed, true));

        if ($encoded === false) {
            throw ExtensionFilesUnreadable::cannotBeUnpacked();
        }

        return array_map(
            static fn (string $contents): string => (string) base64_decode($contents, true),
            json_decode($encoded, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    /**
     * The digest of the paths and contents, the same in whatever order they are given.
     *
     * @param  array<string, string>  $files
     * @return string
     */
    public static function digestOf(array $files): string
    {
        ksort($files, SORT_STRING);

        $digest = hash_init('sha256');

        foreach ($files as $path => $contents) {
            hash_update($digest, "{$path}\0".strlen($contents)."\0{$contents}");
        }

        return hash_final($digest);
    }
}
