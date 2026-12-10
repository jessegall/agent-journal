<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Lock;

/**
 * @deprecated
 */
final readonly class RecordAgentStoppedHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentResolver $agent,

    ) {}

    public function handle(RecordAgentStoppedCommand $command): void
    {
        $turnId = $command->turnId;

        $agent = $this->agent->byId($command->stack->agentId)->resolve();

        if ($agent->hasAgentStop($turnId)) {
            return;
        }

        $agent->createAgentStop($turnId, $command->stack->sessionId);
    }
}
