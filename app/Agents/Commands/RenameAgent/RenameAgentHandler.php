<?php

declare(strict_types=1);

namespace App\Agents\Commands\RenameAgent;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Gives the agent its new name.
 */
final readonly class RenameAgentHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    public function handle(RenameAgentCommand $command): void
    {
        $this->agent->resolve()->rename($command->name);
    }
}
