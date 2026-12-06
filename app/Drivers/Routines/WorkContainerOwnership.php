<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use App\Docker\Dtos\ContainerInspection;
use App\Drivers\AgentContainerLabels;

final readonly class WorkContainerOwnership
{
    public function __construct(private RoutineContainerOwnership $routines) {}

    public function owns(ContainerInspection $found, string $sessionId): bool
    {
        return $found->hasLabel(AgentContainerLabels::SESSION_LABEL, $sessionId)
            && $found->hasLabel(AgentContainerLabels::WORK_LABEL, $sessionId)
            && $this->routines->ownsRecordedStart($found);
    }

    public function isVerified(): bool
    {
        return $this->routines->isVerified();
    }
}
