<?php

declare(strict_types=1);

namespace App\Engine\Projects\Contracts;

/**
 * The choice of whether an agent works in a Git worktree of its own.
 */
interface WorkspaceMode
{
    /**
     * Whether the agent needs a worktree of its own.
     */
    public function isWorktree(): bool;
}
