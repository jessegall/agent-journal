<?php

declare(strict_types=1);

namespace App\Agents;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Sessions\Contracts\AgentDirectory as AgentDirectoryContract;
use App\States\Exceptions\StackTargetRefused;
use Illuminate\Database\Eloquent\Builder;

/**
 * The agents the current actor may see, read as rows.
 */
final readonly class AgentDirectory implements AgentDirectoryContract
{
    public function __construct(
        private CurrentActor $actors,
        private AgentInspection $inspection,
    ) {}

    public function visibleAgent(string $agentId): Agent
    {
        $agent = $this->visibleQuery()->whereKey($agentId)->first();

        if ($agent === null) {
            throw StackTargetRefused::forTarget("agent {$agentId}");
        }

        return $agent;
    }

    public function visibleQuery(): Builder
    {
        return $this->inspection->agentsSeenBy($this->actors->actor());
    }
}
