<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;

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
     * The modes a user or an agent chooses for a folder; a worktree is only made for a dispatched writer.
     *
     * @return list<self>
     */
    public static function chosen(): array
    {
        return [self::ProjectFolder, self::SeparateCopy];
    }

    /**
     * The mode of the value, when a user or an agent may choose it.
     *
     * @param  string  $value
     * @return Option<self>
     */
    public static function findChosen(string $value): Option
    {
        return Option::fromValue(self::tryFrom($value))->filter(static fn (self $mode): bool => $mode->isChosen());
    }

    /**
     * Whether a user or an agent chooses this mode for a folder.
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

    /**
     * What a user calls it.
     */
    public function label(): string
    {
        return match ($this) {
            self::ProjectFolder => __('projects.folder_mode.project_folder'),
            self::SeparateCopy => __('projects.folder_mode.separate_copy'),
            self::Worktree => __('projects.folder_mode.worktree'),
        };
    }
}
