<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChangeAgentProjects;

use App\Agents\AgentProjectAssignment;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Data\AgentProjectChangeData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Enums\RestartSetting;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\AgentProjectsStale;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('Project changes and the restart that applies them commit together.')]
final readonly class ChangeAgentProjectsHandler implements CommandHandler
{
    public function __construct(
        private AgentProjectAssignment $assignment,
        #[Resolver(lock: true)]
        private AgentResolver $agentResolver,
    ) {}

    /**
     * @return Generator<int, RestartAgentCommand>
     */
    public function handle(ChangeAgentProjectsCommand $command): Generator
    {
        $agent = $this->agentResolver->forFolderChange($command->agentId)->one()->resolve();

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
