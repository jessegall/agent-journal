<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Exceptions;

use RuntimeException;

/**
 * A folder to list or walk that does not exist, or that is a file.
 *
 * @deprecated
 */
final class FolderMissing extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self("No folder is at {$path}.");
    }
}
