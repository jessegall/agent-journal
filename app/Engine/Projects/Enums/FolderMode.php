<?php

declare(strict_types=1);

namespace App\Engine\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an actor works in: the project's own folder, a separate copy of it on a branch of its own, or, for an agent
 * another agent dispatched to write, a Git worktree of the project on a branch of its own.
 */
enum FolderMode: string
{
    use ComparesSelf;
    case ProjectFolder = 'project-folder';
    case SeparateCopy = 'separate-copy';

    case Worktree = 'worktree';

    /**
     * The modes a person or an agent chooses for a folder; a worktree is only made for a dispatched writer.
     *
     * @return list<self>
     */
    public static function chosen(): array
    {
        return [
            self::ProjectFolder,
            self::SeparateCopy,
        ];
    }

    /**
     * Whether a person or an agent chooses this mode for a folder.
     */
    public function isChosen(): bool
    {
        return $this->isOneOf(...self::chosen());
    }

    /**
     * The choice that is not this one.
     */
    public function opposite(): self
    {
        return match ($this) {
            self::ProjectFolder => self::SeparateCopy,
            self::SeparateCopy, self::Worktree => self::ProjectFolder,
        };
    }
}
