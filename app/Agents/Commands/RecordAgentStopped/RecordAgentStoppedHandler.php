<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentStop;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(Agent::class, [
    new IdScope(new EntryValue('command.stack.agentId')),
])]

// ----------[ Class ]----------

final readonly class RecordAgentStoppedHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentResolver $agent,

    ) {}

    public function handle(RecordAgentStoppedCommand $command): void
    {
        $agent = $this->agent->resolve();

        AgentStop::create($command->turnId, $agent, $command->stack->sessionId);
    }
}
