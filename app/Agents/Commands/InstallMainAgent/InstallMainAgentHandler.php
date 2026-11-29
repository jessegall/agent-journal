<?php

declare(strict_types=1);

namespace App\Agents\Commands\InstallMainAgent;

use App\Agents\Commands\CreateAgent\CreateAgentCommand;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Agents\MainAgentDesignation;
use App\Models\Projects\Environment;
use App\Support\ActorReference;
use App\Values\ProfileBase;
use Generator;

final readonly class InstallMainAgentHandler implements CommandHandler
{
    /**
     * @return Generator<int, CreateAgentCommand, ActorReference, void>
     */
    public function handle(InstallMainAgentCommand $command): Generator
    {
        if (MainAgentDesignation::isDesignated()) {
            return;
        }

        $main = ProfileBase::mainAgent();
        // The installation's own main agent works in the installation's default environment, directly.
        $workspace = Environment::findDefaultOf($command->projectId)->installationWorkspace();
        $actor = yield new CreateAgentCommand($main->label, $main->key, $command->projectId, $workspace);
        $agent = Agent::query()->findOrFail($actor->id);

        MainAgentDesignation::create($agent);
    }
}
