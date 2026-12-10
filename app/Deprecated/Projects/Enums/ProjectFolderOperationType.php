<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Enums;

/**
 * What the project manager does with a folder: prepare it, or read back what an earlier preparation left.
 *
 * @deprecated
 */
enum ProjectFolderOperationType: string
{
    case Prepare = 'prepare';
    case Inspect = 'inspect';
}
