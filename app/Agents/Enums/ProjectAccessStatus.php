<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * How far the owner's saved access of an agent to one project has come.
 */
enum ProjectAccessStatus: string
{
    // The agent's grant is what the owner saved.
    case Saved = 'saved';
    // The saved access adds or widens what the agent holds and waits until its running session ends.
    case Pending = 'pending';
    // The saved access takes something away: the session was asked to stop and the old access is not confirmed gone.
    case Stopping = 'stopping';
    // Applying the saved access failed; the owner's choice is kept and can be saved again.
    case Failed = 'failed';
}
