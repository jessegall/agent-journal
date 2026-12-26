<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The two lists of folders a plugin has for a project.
 */
enum FolderList: string
{
    use ComparesSelf;

    case Checked = 'checked';
    case LeftOut = 'left_out';
}
