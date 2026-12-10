<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Navigation\Exceptions;

use App\Deprecated\Support\Files\Enums\RootFolder;
use RuntimeException;

/**
 * A path the file funnel never enters: a closed folder inside a root folder, or a private root folder reached from outside it.
 *
 * @deprecated
 */
final class FolderClosed extends RuntimeException
{
    public static function at(string $folder): self
    {
        return new self("The folder {$folder} is closed: no read, list or write enters it.");
    }

    public static function privateRootFolder(RootFolder $folder): self
    {
        return new self("The path lies in the private root folder {$folder->value}, which only its owner names.");
    }
}
