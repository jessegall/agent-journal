<?php

declare(strict_types=1);

namespace App\Projects\Enums;

/**
 * Where an agent's linked worktree stands: being made, ready to work in, or failed with its diagnostic.
 */
enum ProjectWorktreeStatus: string
{
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Failed = 'failed';
}
