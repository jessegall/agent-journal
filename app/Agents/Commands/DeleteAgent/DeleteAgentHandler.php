<?php

declare(strict_types=1);

namespace App\Agents\Commands\DeleteAgent;

use App\Agents\Commands\RetireAgent\RetireAgentCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Generator;

/**
 * @deprecated
 */
#[Atomic]
final readonly class DeleteAgentHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * @return Generator<int, RetireAgentCommand, mixed, void>
     */
    public function handle(DeleteAgentCommand $command): Generator
    {
        yield new RetireAgentCommand($command->agentId);

        $agent = $this->agent->byId($command->agentId)->resolve();

        if (! $agent->isDeleted()) {
            $agent->deleteAt(CarbonImmutable::now());
        }
    }
}
