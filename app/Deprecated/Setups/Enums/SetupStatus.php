<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Enums;

/**
 * Where an owner's run of a setup stands: open while it is followed, dismissed when the owner set it aside, completed
 * once the owner finished it.
 *
 * @deprecated
 */
enum SetupStatus: string
{
    case Open = 'open';
    case Dismissed = 'dismissed';
    case Completed = 'completed';
}
