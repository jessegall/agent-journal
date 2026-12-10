<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\ChangeAgentProjects;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\SetAgentProjects\SetAgentProjectsCommand;
use App\Agents\Data\AgentProjectChangeData;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Exceptions\AgentProjectsStale;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Projects\Commands\ChangeAgentProjects\ChangeAgentProjectsCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class ChangeAgentProjectsHandler implements CommandHandler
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
    public function handle(ChangeAgentProjectsCommand $command): Generator
    {
        $agent = $this->agent->byId($command->agentId)->resolve();

        $this->assertRevision($agent, $command->readAtRevision);

        $agentId = $agent->id;
        $before = $agent->project_set;

        $isChanged = yield from $this->childResult(new SetAgentProjectsCommand($agentId, $command->projects));

        if ($isChanged) {
            $agent->refresh();

            $change = AgentProjectChangeData::from(['previous' => $before, 'revision' => $agent->project_revision]);

            yield new RestartAgentCommand($agentId, [RestartSetting::Projects], $change);
        }
    }

    private function assertRevision(Agent $agent, int $readAtRevision): void
    {
        if ($this->hasChangedProjectRevision($agent, $readAtRevision)) {
            throw AgentProjectsStale::readAgain();
        }
    }

    private function hasChangedProjectRevision(Agent $agent, int $readAtRevision): bool
    {
        return $agent->project_revision !== $readAtRevision;
    }
}
