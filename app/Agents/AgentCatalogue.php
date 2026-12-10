<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\Agent;
use App\Sessions\Contracts\AgentCatalogue as AgentCatalogueContract;
use App\States\Exceptions\StackTargetRefused;
use Illuminate\Database\Eloquent\Builder;

/**
 * The agents the current actor may see, read as rows.
 *
 * @deprecated
 */
final readonly class AgentCatalogue implements AgentCatalogueContract
{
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
        return Agent::query();
    }
}
