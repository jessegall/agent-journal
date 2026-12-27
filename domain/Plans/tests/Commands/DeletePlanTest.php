<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Events\PlanDeleted;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeletePlanCommand::class)]
final class DeletePlanTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

    public function test_the_plan_goes_with_its_phases_and_their_tasks(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        $task = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));
        $this->recordEvents();

        $this->dispatch(new DeletePlanCommand($plan->id));

        $this->assertDatabaseCount('plans', 0);
        $this->assertDatabaseCount('plan_phases', 0);
        $this->assertDatabaseCount('plan_phase_tasks', 0);
        $this->assertSame($task->id, $this->domain(TasksApi::class)->findOrFailById($task->id)->id);
        $this->assertRaised(PlanDeleted::class);
    }
}
