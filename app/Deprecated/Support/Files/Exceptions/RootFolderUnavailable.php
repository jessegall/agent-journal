<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Files\Exceptions;

use App\Deprecated\Support\Files\Enums\RootFolder;
use RuntimeException;

/**
 * A root folder whose folder on the host is not configured or does not exist, found when the root folder is first used.
 *
 * @deprecated
 */
final class RootFolderUnavailable extends RuntimeException
{
    public static function for(RootFolder $folder): self
    {
        return new self(
            "The root folder {$folder->value} has no folder on the host: set {$folder->rootSetting()} to a folder that exists.",
        );
    }
}
