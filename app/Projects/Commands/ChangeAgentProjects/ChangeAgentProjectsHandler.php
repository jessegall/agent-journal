<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChangeAgentProjects;

use App\Agents\AgentProjectAssignment;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\AgentProjectsStale;
use Generator;

#[AtomicChildren('Project changes and the restart that applies them commit together.')]
final readonly class ChangeAgentProjectsHandler implements CommandHandler
{
    public function __construct(private AgentProjectAssignment $assignment) {}

    /**
     * @return Generator<int, RestartAgentCommand>
     */
    public function handle(ChangeAgentProjectsCommand $command): Generator
    {
        $agent = Agent::findLockedForFolderChange($command->agentId);

        if ($agent->project_revision !== $command->readAtRevision) {
            throw AgentProjectsStale::readAgain();
        }

        if ($this->assignment->change($agent, $command->projects)) {
            yield new RestartAgentCommand($agent->id, [RestartSetting::Projects]);
        }
    }
}
