<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Projects\Contracts;
use Override;

/**
 * The folder an agent uses directly or in a worktree of its own.
 */
enum WorkspaceMode: string implements Contracts\WorkspaceMode
{
    use ComparesSelf;

    case Direct = 'direct';
    case Worktree = 'worktree';

    #[Override]
    public function isWorktree(): bool
    {
        return $this === self::Worktree;
    }
}
