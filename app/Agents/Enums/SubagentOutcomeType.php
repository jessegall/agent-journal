<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * How a delegated job ended: its child reported, it failed, its parent or the owner cancelled it, or its deadline
 * passed first.
 */
enum SubagentOutcomeType: string
{
    case Reported = 'reported';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case TimedOut = 'timed_out';
}
