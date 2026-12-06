<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentStop;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

final readonly class RecordAgentStoppedHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Bind('command.stack.agentId')]
        private AgentResolver $agent,

    ) {}

    public function handle(RecordAgentStoppedCommand $command): void
    {
        $agent = $this->agent->resolve();

        AgentStop::create($command->turnId, $agent, $command->stack->sessionId);
    }
}
