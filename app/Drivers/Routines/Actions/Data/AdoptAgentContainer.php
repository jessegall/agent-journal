<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\AgentContainerObservation;
use App\Drivers\Routines\Data\AgentStartPlan;
use Spatie\LaravelData\Data;

final class AdoptAgentContainer extends Data implements RoutineData
{
    public function __construct(
        public readonly AgentStartPlan $plan,
        public readonly AgentContainerObservation $observation,
    ) {}
}
