<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Contracts;

use App\Agents\Models\Agent;
use App\Deprecated\States\Exceptions\StackTargetRefused;
use Illuminate\Database\Eloquent\Builder;

/**
 * The agents whoever acts in this request may see, idle ones included: every one for the user, only itself for an
 * agent.
 *
 * @deprecated
 */
interface AgentCatalogue
{
    /**
     * One agent the actor may see, refused like a missing one when it is out of sight.
     *
     * @throws StackTargetRefused
     */
    public function visibleAgent(string $agentId): Agent;

    /**
     * A query of agents visible to the current actor, for a bounded listing that sets its own order.
     *
     * @return Builder<Agent>
     */
    public function visibleQuery(): Builder;
}
