<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Illuminate\Support\Str;

/**
 * What came of asking to move a branch of a project a step forward.
 */
enum BranchMoveOutcome: string
{
    use ComparesSelf;

    /**
     * The branch stands on the new commit.
     */
    case Moved = 'moved';

    /**
     * The branch is not on the expected commit.
     */
    case ChangedSince = 'changed';

    /**
     * The new commit does not come after the expected one.
     */
    case NotForward = 'not-forward';

    /**
     * Files that are not committed are in the way in the folder that stands on the branch.
     */
    case LooseChanges = 'loose';

    /**
     * Another worktree of the repository stands on the branch.
     */
    case CheckedOutElsewhere = 'elsewhere';

    /**
     * The folder could not be reached, so nothing was done.
     */
    case Unreachable = 'unreachable';

    /**
     * Git could not do it or did not say what it did.
     */
    case Failed = 'failed';

    /**
     * The outcome the move script printed; failed when it printed none.
     */
    public static function fromPrinted(string $printed): self
    {
        $line = Str::of($printed)->trim()->afterLast("\n")->toString();

        if (! Str::startsWith($line, 'move ')) {
            return self::Failed;
        }

        return self::tryFrom(Str::after($line, 'move ')) ?? self::Failed;
    }
}
