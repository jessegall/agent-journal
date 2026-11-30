<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * What came of the owner's edit of an agent's access to one project.
 */
enum AgentProjectOutcome: string
{
    // The agent's grant is what the owner asked for, from its next start.
    case Applied = 'applied';
    // The edit adds or widens access and waits until the running session ends.
    case Pending = 'pending';
    // The edit takes access away: the running session was asked to stop and the old access is not yet confirmed gone.
    case Stopping = 'stopping';
    // The edit set the project back to the access the agent holds, so the waiting edit was taken back.
    case Cancelled = 'withdrawn';
}
