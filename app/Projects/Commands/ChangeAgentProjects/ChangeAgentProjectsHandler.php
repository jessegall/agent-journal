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
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Exceptions\AgentProjectsStale;
use App\Resolvers\Agents\AgentResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
final readonly class ChangeAgentProjectsHandler implements CommandHandler
{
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

        if ($agent->project_revision !== $command->readAtRevision) {
            throw AgentProjectsStale::readAgain();
        }

        $before = AgentProjectSetData::ofAgent($agent->id);

        $isChanged = yield from Child::result(new SetAgentProjectsCommand($agent->id, $command->projects));

        if ($isChanged) {
            $agent->refresh();
            $change = AgentProjectChangeData::from(['previous' => $before, 'revision' => $agent->project_revision]);

            yield new RestartAgentCommand($agent->id, [RestartSetting::Projects], $change);
        }
    }
}
