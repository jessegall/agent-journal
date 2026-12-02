<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Agents\Models\Agent;
use App\States\Exceptions\StackTargetRefused;
use App\Support\HomeAgent;
use Illuminate\Database\Eloquent\Builder;

/**
 * The agents whoever acts in this request may see, idle ones included: every one for the user, only itself for an
 * agent.
 */
interface AgentDirectory
{
    /**
     * @return list<HomeAgent>
     */
    public function visible(): array;

    /**
     * The agents among those ids the actor may see, in the order of the ids; one out of sight is left out.
     *
     * @param  list<string>  $ids
     * @return list<HomeAgent>
     */
    public function visibleAmong(array $ids): array;

    /**
     * One agent the actor may see, refused like a missing one when it is out of sight.
     *
     * @throws StackTargetRefused
     */
    public function visibleAgent(string $agentId): HomeAgent;

    /**
     * A query of agents visible to the current actor, for a bounded listing that sets its own order.
     *
     * @return Builder<Agent>
     */
    public function visibleQuery(): Builder;
}
