<?php

declare(strict_types=1);

namespace App\Projects\Enums;

/**
 * How an agent works in its project's files: in the source's folder itself, or in a Git worktree of its own.
 */
enum WorkspaceMode: string
{
    case Direct = 'direct';
    case Worktree = 'worktree';
}
