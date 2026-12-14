<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What holds the files of a project: a folder of the user's machine, or a volume of the agents' Docker.
 */
enum StorageType: string
{
    use ComparesSelf;
    case Folder = 'folder';
    case Volume = 'volume';
}
