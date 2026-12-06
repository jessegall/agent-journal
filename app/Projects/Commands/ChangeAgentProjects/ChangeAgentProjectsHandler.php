<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChangeAgentProjects;

use App\Agents\AgentProjectAssignment;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Data\AgentProjectChangeData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\AgentProjectsStale;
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

#[AtomicChildren('Project changes and the restart that applies them commit together.')]
final readonly class ChangeAgentProjectsHandler implements CommandHandler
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
    public function handle(ChangeAgentProjectsCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        if ($agent->project_revision !== $command->readAtRevision) {
            throw AgentProjectsStale::readAgain();
        }

        $before = AgentProjectSetData::ofAgent($agent->id);

        if ($this->assignment->change($agent, $command->projects)) {
            $change = AgentProjectChangeData::from(['previous' => $before, 'revision' => $agent->project_revision]);

            yield new RestartAgentCommand($agent->id, [RestartSetting::Projects], $change);
        }
    }
}
