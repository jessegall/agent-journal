<?php

declare(strict_types=1);

namespace App\Support\Docker\Enums;

/**
 * What a mount brings into a container: a folder of the daemon's machine, a named volume, or an empty in-memory folder
 * that covers what lies beneath it.
 */
enum MountType: string
{
    case Bind = 'bind';
    case Volume = 'volume';
    case Tmpfs = 'tmpfs';
}
