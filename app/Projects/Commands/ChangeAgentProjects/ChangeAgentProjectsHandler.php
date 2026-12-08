<?php

declare(strict_types=1);

namespace App\Projects\Commands\ChangeAgentProjects;

use App\Agents\Commands\RestartAgent\RestartAgentCommand;
use App\Agents\Commands\SetAgentProjects\SetAgentProjectsCommand;
use App\Agents\Data\AgentProjectChangeData;
use App\Agents\Data\AgentProjectSetData;
use App\Agents\Enums\RestartSetting;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\AgentProjectsStale;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
final readonly class ChangeAgentProjectsHandler implements CommandHandler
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
     * @return Generator<int, SetAgentProjectsCommand|RestartAgentCommand, mixed, void>
     */
    public function handle(ChangeAgentProjectsCommand $command): Generator
    {
        $agent = $this->agent->resolve();

        $this->assertRevision($agent, $command->readAtRevision);

        $agentId = $agent->id;
        $before = AgentProjectSetData::ofAgent($agentId);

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
