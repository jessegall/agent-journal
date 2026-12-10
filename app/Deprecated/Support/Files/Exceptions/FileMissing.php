<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Exceptions;

use RuntimeException;

/**
 * A path inside its root folder that names no file or folder.
 *
 * @deprecated
 */
final class FileMissing extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self("No file is at {$path}.");
    }
}
