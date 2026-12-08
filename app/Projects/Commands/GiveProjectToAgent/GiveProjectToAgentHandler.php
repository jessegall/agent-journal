<?php

declare(strict_types=1);

namespace App\Projects\Commands\GiveProjectToAgent;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\SetAgentProjects\SetAgentProjectsCommand;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Locks the agent, then it works in the project too, in the mode given, beside the projects it already has; a project
 * without a ready folder is refused.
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

        #[Bind, Lock]
        private AgentResolver $agent,

    ) {}

    /**
     * The agent works in the project too; a running agent restarts to take it.
     *
     * @return Generator<int, SetAgentProjectsCommand|RestartAgentCommand, mixed, void>
     */
    public function handle(GiveProjectToAgentCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $agentId = $agent->id;
        $projects = AgentProjectSetData::ofAgent($agentId)->withProject($command->projectId, $command->mode);

        $isChanged = yield from $this->childResult(new SetAgentProjectsCommand($agentId, $projects));

        if ($isChanged) {
            yield new RestartAgentCommand($agentId, [RestartSetting::Projects]);
        }
    }
}
