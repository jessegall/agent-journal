<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Exceptions;

use RuntimeException;

/**
 * A file inside its root folder that the journal's process may not open.
 *
 * @deprecated
 */
final class FileUnreadable extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self("The file at {$path} cannot be opened.");
    }
}
