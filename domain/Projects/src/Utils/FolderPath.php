<?php

declare(strict_types=1);

namespace Domain\Projects\Utils;

use Illuminate\Support\Str;

/**
 * Calculations on the path of a folder.
 */
final readonly class FolderPath
{
    /**
     * The folders the path lies in, from the root down: /a and /a/b for /a/b/c.
     *
     * @param  string  $location
     * @return list<string>
     */
    public static function foldersAround(string $location): array
    {
        $names = Str::of($location)->split('#/#', flags: PREG_SPLIT_NO_EMPTY)->all();
        $folders = [];

        foreach (array_keys(array_slice($names, 1)) as $depth) {
            $folders[] = '/'.implode('/', array_slice($names, 0, $depth + 1));
        }

        return $folders;
    }
}
