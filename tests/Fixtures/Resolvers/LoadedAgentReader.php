<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * A class that reads its agent under a lock with the agent's restarts loaded in the same read.
 */
final readonly class LoadedAgentReader
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(
        #[Bind, Lock, Load('restarts')]
        private AgentResolver $agent,
    ) {}

    public function areRestartsLoaded(): bool
    {
        return $this->agent->resolve()->relationLoaded('restarts');
    }

    public function restartCount(): int
    {
        return $this->agent->resolve()->restarts->count();
    }
}
