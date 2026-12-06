<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Docker\Dtos\ContainerInspection;
use App\Drivers\AgentContainerService;

final readonly class WorkContainerOwnership
{
    public function __construct(private RoutineContainerOwnership $routines) {}

    public function owns(ContainerInspection $found, string $sessionId): bool
    {
        return $found->hasLabel(AgentContainerService::SESSION_LABEL, $sessionId)
            && $found->hasLabel(AgentContainerService::WORK_LABEL, $sessionId)
            && $this->routines->ownsRecordedStart($found);
    }

    public function isVerified(): bool
    {
        return $this->routines->isVerified();
    }
}
