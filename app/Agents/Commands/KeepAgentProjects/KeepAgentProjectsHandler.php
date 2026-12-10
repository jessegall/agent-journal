<?php

declare(strict_types=1);

namespace App\Agents\Commands\KeepAgentProjects;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Writes the agent's project set.
 */
final readonly class KeepAgentProjectsHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    public function handle(KeepAgentProjectsCommand $command): void
    {
        $agent = $this->agent->resolve();

        $agent->setProjects($command->projects);
    }
}
