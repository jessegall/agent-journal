<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Sessions\Data\FrozenWorkspace;
use PhpOption\Option;

final class WorkspaceIdentity
{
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
