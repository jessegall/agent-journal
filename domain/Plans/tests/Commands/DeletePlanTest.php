<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PlanDeleted;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(DeletePlanCommand::class)]
final class DeletePlanTest extends EngineTestCase
{
    public function test_the_plan_goes_with_its_phases_and_their_tasks(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $this->domain(PlansDomain::class)->addPhaseTask($this->actor(), $plan->id, $phase->id, $this->task()->id);
        $this->recordEvents();

        $this->dispatch(new DeletePlanCommand($this->actor()->getKey(), $plan->id));

        $this->assertDatabaseCount('plans', 0);
        $this->assertDatabaseCount('plan_phases', 0);
        $this->assertDatabaseCount('plan_phase_tasks', 0);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertRaised(PlanDeleted::class);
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
