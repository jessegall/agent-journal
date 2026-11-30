<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Sessions\AgentProjectUnassigned;
use App\Models\Agents\AgentProjectGrant;

/**
 * An agent unassigned from its project loses its grant there, in the same transaction, so the project is off for it.
 */
#[InCommandTransaction]
final readonly class RevokeUnassignedGrant implements Listener
{
    public function handle(AgentProjectUnassigned $event): void
    {
        $grant = AgentProjectGrant::findOneOfAgentIn($event->agentId, $event->projectId);

        if ($grant === null) {
            return;
        }

        $grant->revoke();
    }
}
