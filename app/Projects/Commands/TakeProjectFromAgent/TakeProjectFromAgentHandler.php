<?php

declare(strict_types=1);

namespace App\Projects\Commands\TakeProjectFromAgent;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\SetAgentProjects\SetAgentProjectsCommand;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * @deprecated
 */
#[Atomic]
final readonly class TakeProjectFromAgentHandler implements CommandHandler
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
     * @return Generator<int, SetAgentProjectsCommand|RestartAgentCommand, mixed, void>
     */
    public function handle(TakeProjectFromAgentCommand $command): Generator
    {
        $agent = $this->agent->byId($command->agentId)->resolve();

        $agentId = $agent->id;
        $projects = $agent->project_set->withoutProject($command->projectId);

        $isChanged = yield from $this->childResult(new SetAgentProjectsCommand($agentId, $projects));

        if ($isChanged) {
            yield new RestartAgentCommand($agentId, [RestartSetting::Projects]);
        }
    }
}
