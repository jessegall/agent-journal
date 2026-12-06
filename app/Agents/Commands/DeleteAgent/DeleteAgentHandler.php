<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeleteAgent;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Generator;

#[AtomicChildren('An agent is retired and marked deleted together, or not at all.')]
final readonly class DeleteAgentHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * @return Generator<int, RetireAgentCommand, mixed, null>
     */
    public function handle(DeleteAgentCommand $command): Generator
    {
        yield new RetireAgentCommand($command->agentId);

        $agent = $this->agent->resolve();

        if (! $agent->isDeleted()) {
            $agent->deleteAt(CarbonImmutable::now());
        }

        return null;
    }
}
