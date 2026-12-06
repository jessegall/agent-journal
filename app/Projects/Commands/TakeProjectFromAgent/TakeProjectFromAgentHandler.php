<?php

declare(strict_types=1);

namespace App\Projects\Commands\TakeProjectFromAgent;

use App\Agents\AgentProjectAssignment;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;

// ----------[ Resolver Scopes ]----------

#[Scoped(Agent::class, [
    new IdScope(new EntryValue('command.agentId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('Leaving the project and taking the remaining projects into the next turn commit together.')]
final readonly class TakeProjectFromAgentHandler implements CommandHandler
{
    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private AgentProjectAssignment $assignment,

    ) {}

    /**
     * @return Generator<int, RestartAgentCommand>
     */
    public function handle(TakeProjectFromAgentCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        if ($this->assignment->take($agent, $command->projectId)) {
            yield new RestartAgentCommand($agent->id, [RestartSetting::Projects]);
        }
    }
}
