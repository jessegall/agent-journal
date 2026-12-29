<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Support;

use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;

/**
 * Seeds a plan of the signed-in actor, with its phases and their tasks.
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

    /**
     * A new task at the end of the phase.
     */
    private function taskIn(PhaseResource $phase, string $title = 'Fix the socket'): TaskResource
    {
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title)));

        $this->dispatch(new AddPhaseTaskCommand($phase->planId, $phase->id, $task->id));

        return $task;
    }
}
