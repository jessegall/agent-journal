<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\RemovePlanTask\RemovePlanTaskCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PlanTaskRemoved;
use Domain\Plans\PlansDomain;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(RemovePlanTaskCommand::class)]
final class RemovePlanTaskTest extends EngineTestCase
{
    public function test_a_task_leaves_the_plan(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();
        $this->domain(PlansDomain::class)->addPhaseTask($this->actor(), $plan->id, $phase->id, $task->id);
        $this->recordEvents();

        $this->dispatch(new RemovePlanTaskCommand($this->actor()->getKey(), $plan->id, $task->id));

        $this->assertDatabaseCount('plan_phase_tasks', 0);
        $this->assertRaised(PlanTaskRemoved::class);
    }

    public function test_a_deleted_task_leaves_every_plan_that_held_it(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();
        $this->domain(PlansDomain::class)->addPhaseTask($this->actor(), $plan->id, $phase->id, $task->id);

        $this->domain(TasksDomain::class)->delete($this->actor(), $task->id);

        $this->assertDatabaseCount('plan_phase_tasks', 0);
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
