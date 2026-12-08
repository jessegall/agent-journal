<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

final readonly class RecordAgentStoppedHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('stack.agentId'), Lock]
        private AgentResolver $agent,

    ) {}

    public function handle(RecordAgentStoppedCommand $command): void
    {
        $turnId = $command->turnId;

        $agent = $this->agent->resolve();

        if ($agent->hasAgentStop($turnId)) {
            return;
        }

        $agent->createAgentStop($turnId, $command->stack->sessionId);
    }
}
