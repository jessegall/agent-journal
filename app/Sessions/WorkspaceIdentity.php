<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Agents\Models\Agent;
use App\Projects\Data\ProjectWorkspace;
use App\Sessions\Data\FrozenWorkspace;
use PhpOption\Option;

final class WorkspaceIdentity
{
    public static function ofAgent(Agent $agent): string
    {
        return self::of(FrozenWorkspace::ofAgent($agent), $agent->project_revision);
    }

    /**
     * The identity of the agent's workspace, taken from the workspaces of grants already read, by grant id.
     *
     * @param  array<string, ProjectWorkspace>  $workspaces
     */
    public static function ofAgentAmong(Agent $agent, array $workspaces): string
    {
        $workspace = $agent->currentWorkspaceAmong($workspaces)
            ->map(fn (ProjectWorkspace $chosen) => FrozenWorkspace::ofWorkspace($chosen, $agent->actorId()));

        return self::of($workspace, $agent->project_revision);
    }

    /**
     * @param  Option<FrozenWorkspace>  $workspace
     */
    public static function of(Option $workspace, int $projectRevision): string
    {
        $chosen = $workspace->getOrElse(null);

        $identity = json_encode([
            $chosen?->projectId,
            $chosen?->environmentId,
            $chosen?->sourceType,
            $chosen?->sourceId,
            $chosen?->mode,
            $projectRevision,
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $identity);
    }
}
