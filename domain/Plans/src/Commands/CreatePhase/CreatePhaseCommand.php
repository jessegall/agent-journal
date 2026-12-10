<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePhase;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Models\Plan;

/**
 * Creates a phase at a plan's end.
 */
final readonly class CreatePhaseCommand extends PlanCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Plan::class)]
        public string $planId,
        public CreatePhaseData $data,
    ) {}
}
