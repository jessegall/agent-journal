<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Data;

final class AgentContainerObservation extends Data implements RoutineData
{
    public function __construct(
        public readonly ContainerReference|null $container,
        public readonly bool $needsStart,
    ) {}

    public function exists(): bool
    {
        return $this->container !== null;
    }
}
