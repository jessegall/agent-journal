<?php

declare(strict_types=1);

namespace App\Projects\Commands\TakeProjectFromAgent;

use App\Agents\AgentProjectAssignment;
use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Enums\RestartSetting;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use Generator;

#[AtomicChildren('Leaving the project and taking the remaining projects into the next turn commit together.')]
final readonly class TakeProjectFromAgentHandler implements CommandHandler
{
    public function __construct(private AgentProjectAssignment $assignment) {}

    /**
     * @return Generator<int, RestartAgentCommand>
     */
    public function handle(TakeProjectFromAgentCommand $command): Generator
    {
        $agent = AgentResolver::forFolderChange($command->agentId)->locked()->one()->resolve();

        if ($this->assignment->take($agent, $command->projectId)) {
            yield new RestartAgentCommand($agent->id, [RestartSetting::Projects]);
        }
    }
}
