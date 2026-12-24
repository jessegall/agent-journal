<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What one entry of a storage's contents is: a file in a state of its own, a branch with commits, a stash or a commit only
 * the reflog still lists.
 */
enum StorageEntryType: string
{
    use ComparesSelf;
    case Staged = 'staged';
    case Changed = 'changed';
    case New = 'new';
    case Ignored = 'ignored';
    case BranchCommits = 'commits';
    case SideBranch = 'side';
    case Stash = 'stash';
    case ReflogCommit = 'reflog';

    /**
     * Whether it is a file with work that is in no commit.
     */
    public function isUncommitted(): bool
    {
        return $this->isOneOf(self::Staged, self::Changed, self::New);
    }
}
