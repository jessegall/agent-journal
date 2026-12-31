<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Policies\AgentServiceLimitPolicy;

/**
 * Reads an agent for somebody who may set its services.
 */
final readonly class ManagedAgentReader
{
    public function __construct(private AgentsApi $agents, private AgentServiceLimitPolicy $policy) {}

    /**
     * The agent with the id.
     *
     * @param  Actor  $actor
     * @param  string  $agentId
     * @return AgentContract
     *
     * @throws IntegrationAccountRefused for who may not set its services
     */
    public function read(Actor $actor, string $agentId): AgentContract
    {
        $agent = $this->agents->findOrFailById($agentId);

        if (! $this->policy->limit($actor, $agent)) {
            throw IntegrationAccountRefused::limitNotYours();
        }

        if ($agent->isNative) {
            throw IntegrationAccountRefused::limitNative();
        }

        return $agent;
    }
}
