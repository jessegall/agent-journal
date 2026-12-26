<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a journal child agent works: in its parent's checkout, or in a worktree of its own.
 */
enum WorkspaceMode: string
{
    use ComparesSelf;

    case Direct = 'direct';
    case Worktree = 'worktree';
}
