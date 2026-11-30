<?php

declare(strict_types=1);

namespace App\Sessions\Values;

use App\Models\Agents\Agent;
use PhpOption\Option;

final class WorkspaceIdentity
{
    public static function ofAgent(Agent $agent): string
    {
        return self::of(FrozenWorkspace::ofAgent($agent), $agent->project_revision);
    }

    /**
     * @param  Option<FrozenWorkspace>  $workspace
     */
    public static function of(Option $workspace, int $projectRevision): string
    {
        $chosen = $workspace->getOrElse(null);

        return hash('sha256', json_encode([
            $chosen?->projectId,
            $chosen?->environmentId,
            $chosen?->sourceType,
            $chosen?->sourceId,
            $chosen?->mode,
            $projectRevision,
        ], JSON_THROW_ON_ERROR));
    }
}
