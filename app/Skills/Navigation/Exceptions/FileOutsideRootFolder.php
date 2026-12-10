<?php

declare(strict_types=1);

namespace App\Skills\Navigation\Exceptions;

use App\Support\Files\Enums\RootFolder;
use InvalidArgumentException;

/**
 * An absolute path given from outside, such as a command's --file, that lies in none of the open root folders.
 *
 * @deprecated
 */
final class FileOutsideRootFolder extends InvalidArgumentException
{
    public static function given(): self
    {
        $names = array_map(fn (RootFolder $rootFolder) => $rootFolder->value, RootFolder::notPrivate());
        $rootFolders = implode(', ', $names);

        return new self("The file lies outside every root folder a path may name; name a file in one of these: {$rootFolders}.");
    }
}
