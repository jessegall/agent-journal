<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;

/**
 * The work a subagent was given, as other domains get it.
 */
interface AgentAssignmentContract extends ApiRecord
{
    /**
     * The actor of the subagent.
     */
    public string $childActorId { get; }

    /**
     * The inbox the subagent shares with the agent that gave it the work.
     */
    public string $inboxId { get; }
}
