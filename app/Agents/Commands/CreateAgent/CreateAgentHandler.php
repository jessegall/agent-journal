<?php

declare(strict_types=1);

namespace App\Agents\Commands\CreateAgent;

use App\Actors\Contracts\PersonalInboxProvisioner;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Projects\Environment;
use App\Support\ActorReference;

/**
 * Creates the agent inside the command's transaction, so a nested run from an owner's command joins that transaction.
 */
final readonly class CreateAgentHandler implements CommandHandler
{
    public function __construct(private PersonalInboxProvisioner $desks) {}

    public function handle(CreateAgentCommand $command): ActorReference
    {
        $workspace = $command->workspace ?? Environment::findDefaultOf($command->projectId)->installation_workspace;
        $agent = Agent::create($command->name, $command->profileKey, $workspace);
        $actor = ActorReference::of($agent);
        $this->desks->provision($actor, $agent->name);

        return $actor;
    }
}
