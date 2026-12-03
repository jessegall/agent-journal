<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Assignments\Contracts\AutoAssignmentActivity;
use App\Support\ActorReference;

/**
 * An agent may take work while it is not retired and one of its sessions still runs; a silent session still runs,
 * since heartbeat silence is not an end.
 */
final readonly class AgentActivity implements AutoAssignmentActivity
{
    public function canTakeWork(ActorReference $actor): bool
    {
        $agent = Agent::query()->find($actor->id);

        if ($agent === null || $agent->isRetired()) {
            return false;
        }

        return AgentSession::query()->runningFor($agent->id)->exists();
    }
}
