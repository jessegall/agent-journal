<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Enums;

/**
 * How an agent works in its project's files: in the source's folder itself, or in a Git worktree of its own.
 *
 * @deprecated
 */
enum WorkspaceMode: string
{
    case Direct = 'direct';
    case Worktree = 'worktree';

    /**
     * The line beside an agent that works in a project in this mode.
     */
    public function workLine(): string
    {
        return match ($this) {
            self::Direct => 'Works in the folder',
            self::Worktree => 'Works in its own worktree',
        };
    }
}
