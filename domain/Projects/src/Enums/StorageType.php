<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * What holds the files of a project: a folder of the user's machine, or a volume of the agents' Docker.
 */
enum StorageType: string
{
    case Folder = 'folder';
    case Volume = 'volume';
}
