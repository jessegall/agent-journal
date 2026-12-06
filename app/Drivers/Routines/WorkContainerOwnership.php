<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Docker\ContainerOwnership;
use App\Docker\Dtos\ContainerInspection;
use App\Drivers\AgentContainerService;

final readonly class WorkContainerOwnership
{
    public function __construct(private ContainerOwnership $ownership, private RoutineContainerOwnership $routines) {}

    public function owns(ContainerInspection $found, string $sessionId): bool
    {
        $labels = $found->config->labels;
        $owned = $this->routines->recognizes($found) || $this->ownership->hasCreatorOperation($found);

        return $owned && $this->ownership->hasScope($labels)
            && $found->hasLabel(AgentContainerService::SESSION_LABEL, $sessionId)
            && $found->hasLabel(AgentContainerService::WORK_LABEL, $sessionId)
            && $found->isAsStarted();
    }

    public function isVerified(): bool
    {
        return $this->ownership->isVerified();
    }
}
