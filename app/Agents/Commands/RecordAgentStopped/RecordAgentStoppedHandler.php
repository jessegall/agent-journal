<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentStop;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

final readonly class RecordAgentStoppedHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<mixed> & RecordResolver<Agent>  $agent
     */
    public function __construct(
        #[Scoped([new IdScope(new EntryValue('command.stack.agentId'))])]
        private AgentResolver&RecordResolver $agent
    ) {}

    public function handle(RecordAgentStoppedCommand $command): void
    {
        $agent = $this->agent->resolve();

        AgentStop::create($command->turnId, $agent, $command->stack->sessionId);
    }
}
