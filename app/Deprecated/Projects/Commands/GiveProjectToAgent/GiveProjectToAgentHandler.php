<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\GiveProjectToAgent;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\SetAgentProjects\SetAgentProjectsCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Projects\Commands\GiveProjectToAgent\GiveProjectToAgentCommand;

/**
 * Locks the agent, then it works in the project too, in the mode given, beside the projects it already has; a project
 * without a ready folder is refused.
 *
 * @deprecated
 */
#[Atomic]
final readonly class GiveProjectToAgentHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  AgentResolver<Agent>  $agent
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * The agent works in the project too; a running agent restarts to take it.
     *
     * @return Generator<int, SetAgentProjectsCommand|RestartAgentCommand, mixed, void>
     */
    public function handle(GiveProjectToAgentCommand $command): Generator
    {
        $agent = $this->agent->byId($command->agentId)->resolve();

        $agentId = $agent->id;
        $projects = $agent->project_set->withProject($command->projectId, $command->mode);

        $isChanged = yield from $this->childResult(new SetAgentProjectsCommand($agentId, $projects));

        if ($isChanged) {
            yield new RestartAgentCommand($agentId, [RestartSetting::Projects]);
        }
    }
}
