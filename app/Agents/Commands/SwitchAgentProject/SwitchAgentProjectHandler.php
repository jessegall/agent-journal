<?php

declare(strict_types=1);

namespace App\Agents\Commands\SwitchAgentProject;

use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Values\ProjectSwitched;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectGrant;

/**
 * Moves the calling agent to the project it chose; choosing the project it already works in changes nothing.
 */
final readonly class SwitchAgentProjectHandler implements CommandHandler
{
    /**
     * @throws AgentProjectChangeRefused
     */
    public function handle(SwitchAgentProjectCommand $command): ProjectSwitched
    {
        $agent = Agent::query()->lockForUpdate()->findOrFail($command->dispatchedBy()->id);
        $grant = AgentProjectGrant::findOneOfAgentIn($agent->id, $command->projectId)
            ?? throw AgentProjectChangeRefused::notGranted($agent->name);

        if ($agent->current_grant_id !== $grant->id) {
            $agent->assertRevisionSeen($command->seenRevision);
            $agent->assignWorkspace($grant);
        }

        return ProjectSwitched::of($grant->project_id, $agent->project_revision);
    }
}
