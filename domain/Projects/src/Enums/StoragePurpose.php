<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a folder or volume of a project is for, as its volume says in Docker.
 */
enum StoragePurpose: string
{
    use ComparesSelf;
    case Repository = 'repository';
    case SeparateCopy = 'separate-copy';
    case Worktree = 'worktree';
    case RestoreTest = 'restore-test';
    case Restore = 'restore';
    case Move = 'move';
    case Previous = 'previous';
    case CleanCopies = 'clean-copies';
}
