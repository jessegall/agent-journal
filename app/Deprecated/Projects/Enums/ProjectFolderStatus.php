<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Enums;

/**
 * Where a project's exported folder stands: being prepared, ready for agents, failed with a diagnostic, or removed.
 *
 * @deprecated
 */
enum ProjectFolderStatus: string
{
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Failed = 'failed';
    case Removed = 'removed';
}
