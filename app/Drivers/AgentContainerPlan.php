<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Agents\Models\AgentSession;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\Enums\AgentContainerAccess;
use App\Sessions\Models\SessionTurn;

final class AgentContainerPlan
{
    private ContainerInspection|null $inspection = null;

    public function __construct(
        public readonly ContainerDriver $driver,
        public readonly AgentSession $session,
        public readonly SessionTurn $turn,
        public readonly ContainerStart $start,
        public readonly AgentContainerAccess $access,
    ) {}

    public function recordInspection(ContainerInspection $found): void
    {
        $this->inspection = $found;
    }

    public function hasContainer(): bool
    {
        return $this->inspection !== null;
    }

    public function inspection(): ContainerInspection|null
    {
        return $this->inspection;
    }
}
