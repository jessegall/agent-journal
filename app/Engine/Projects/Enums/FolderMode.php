<?php

declare(strict_types=1);

namespace App\Engine\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an actor works in: the project's own folder, or a separate copy of it on a branch of its own.
 */
enum FolderMode: string
{
    use ComparesSelf;
    case ProjectFolder = 'project-folder';
    case SeparateCopy = 'separate-copy';

    /**
     * The choice that is not this one.
     */
    public function opposite(): self
    {
        return match ($this) {
            self::ProjectFolder => self::SeparateCopy,
            self::SeparateCopy => self::ProjectFolder,
        };
    }
}
