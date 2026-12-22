<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the files of a release come from: a package the journal ships, a folder the owner put in the imports folder,
 * or one exact commit of a Git repository.
 */
enum PluginSourceType: string
{
    use ComparesSelf;

    case Shipped = 'shipped';
    case Folder = 'folder';
    case Git = 'git';
}
