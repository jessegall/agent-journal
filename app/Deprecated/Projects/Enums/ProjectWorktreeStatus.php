<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Enums;

/**
 * Where an agent's linked worktree stands: being made, ready to work in, failed with its diagnostic, being removed by
 * the owner, or removed with its branch kept.
 *
 * @deprecated
 */
enum ProjectWorktreeStatus: string
{
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Failed = 'failed';
    case Removing = 'removing';
    case Removed = 'removed';

    /**
     * Whether a checkout may still be on disk, so the project keeps it until the owner removes it.
     */
    public function isRetained(): bool
    {
        return in_array($this, [self::Preparing, self::Ready, self::Failed, self::Removing], true);
    }
}
