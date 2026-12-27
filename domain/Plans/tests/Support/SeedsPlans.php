<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;

/**
 * Seeds a plan of the signed-in actor, with its phases.
 */
trait SeedsPlans
{
    /**
     * A new plan.
     */
    private function plan(): PlanResource
    {
        $this->actor();

        return $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));
    }

    /**
     * A new phase at the end of the plan.
     */
    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
    }
}
