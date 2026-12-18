<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePhase;

use App\Engine\Bus\Attributes\Target;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PhaseResource;

/**
 * Creates a phase at a plan's end.
 *
 * @extends PlanCommand<PhaseResource>
 */
final readonly class CreatePhaseCommand extends PlanCommand
{
    public function __construct(
        #[Target(Plan::class)]
        public string $planId,
        public CreatePhaseData $data,
    ) {}
}
