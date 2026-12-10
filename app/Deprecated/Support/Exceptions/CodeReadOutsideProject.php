<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Exceptions;

use App\Deprecated\Support\Files\Enums\RootFolder;
use LogicException;

/**
 * A code read of a root folder other than the project: only the project's own code is kept for the life of a process.
 *
 * @deprecated
 */
final class CodeReadOutsideProject extends LogicException
{
    public static function for(RootFolder $rootFolder): self
    {
        return new self("Code is read from the project only, never from the root folder {$rootFolder->value}; read it as data.");
    }
}
