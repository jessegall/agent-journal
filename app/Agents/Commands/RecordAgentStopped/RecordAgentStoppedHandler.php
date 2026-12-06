<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Models\AgentStop;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RecordAgentStoppedHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private AgentResolver $agentResolver) {}

    public function handle(RecordAgentStoppedCommand $command): void
    {
        $agent = $this->agentResolver->oneById($command->stack->agentId)->resolve();

        AgentStop::create($command->turnId, $agent, $command->stack->sessionId);
    }
}
