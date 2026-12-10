<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\DeletePhase\DeletePhaseCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PhaseDeleted;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(DeletePhaseCommand::class)]
final class DeletePhaseTest extends EngineTestCase
{
    public function test_the_phase_goes_and_its_tasks_leave_the_plan(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $this->domain(PlansDomain::class)->addPhaseTask($this->actor(), $plan->id, $phase->id, $this->task()->id);
        $this->recordEvents();

        $this->dispatch(new DeletePhaseCommand($this->actor()->getKey(), $plan->id, $phase->id));

        $this->assertDatabaseCount('plan_phases', 0);
        $this->assertDatabaseCount('plan_phase_tasks', 0);
        $this->assertRaised(PhaseDeleted::class);
    }

    private function plan(): PlanResource
    {
        return $this->domain(PlansDomain::class)->create($this->actor(), new CreatePlanData('Ship it', 'Release 6.'));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansDomain::class)->createPhase($this->actor(), $plan->id, new CreatePhaseData('Build', 'It runs.'));
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
