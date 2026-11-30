<?php

declare(strict_types=1);

namespace App\States;

use App\Contracts\Work\PendingWorkSource;
use App\Models\Agents\PendingAgentMessage;
use App\Support\ActorReference;

/**
 * Counts the states' messages kept for an idle agent, so the turn request they asked for is not settled as no work.
 */
final readonly class PendingAgentMessageCounter implements PendingWorkSource
{
    public function pendingCount(ActorReference $actor): int
    {
        return PendingAgentMessage::countAttentionFor($actor);
    }
}
