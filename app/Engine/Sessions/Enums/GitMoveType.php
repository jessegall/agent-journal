<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The Git command that brought changed files into an agent's working folder.
 */
enum GitMoveType: string
{
    use ComparesSelf;
    case Merge = 'merge';
    case Checkout = 'checkout';
    case Rebase = 'rebase';
    case Pull = 'pull';
    case CherryPick = 'cherry_pick';
    case Stash = 'stash';
}
