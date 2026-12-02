<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Agents\Enums\ProjectAccessSetting;

/**
 * The owner asks to change one agent's access to a project: every agent that holds the project answers first.
 */
final class ProjectAccessChangeRequested extends ProjectChangeRequested
{
    public function __construct(
        string $projectId,
        public readonly string $agentId,
        public readonly ProjectAccessSetting $access,
    ) {
        parent::__construct($projectId);
    }
}
