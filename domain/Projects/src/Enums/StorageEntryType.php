<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * What one entry of a storage's contents is: a file in a state of its own, a branch with commits, a stash or a commit only
 * the reflog still lists.
 */
enum StorageEntryType: string
{
    case Staged = 'staged';
    case Changed = 'changed';
    case New = 'new';
    case Ignored = 'ignored';
    case SideBranch = 'side';
    case Stash = 'stash';
    case ReflogCommit = 'reflog';
}
