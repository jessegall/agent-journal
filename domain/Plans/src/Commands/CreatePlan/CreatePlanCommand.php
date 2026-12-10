<?php

declare(strict_types=1);

namespace Domain\Plans\Commands\CreatePlan;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use Domain\Plans\Commands\PlanCommand;
use Domain\Plans\Data\CreatePlanData;

/**
 * Creates a draft plan with the next plan number.
 */
final readonly class CreatePlanCommand extends PlanCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public CreatePlanData $data,
    ) {}
}
