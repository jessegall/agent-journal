<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Enums\ProjectAccess;
use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentWorkspaceChosen;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;

/**
 * Grants the agent its chosen workspace's project, writable, and makes that grant the one it works in, in the same
 * transaction as the choice.
 */
#[InCommandTransaction]
final readonly class GrantChosenWorkspace implements Listener
{
    public function handle(AgentWorkspaceChosen $event): void
    {
        $agent = Agent::query()->findOrFail($event->agentId);
        $grant = AgentProjectGrant::create($agent, $event->workspace, ProjectAccess::Writable);
        $agent->workIn($grant);
    }
}
