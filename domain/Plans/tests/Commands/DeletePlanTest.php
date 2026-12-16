<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PlanDeleted;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[CommandTest(DeletePlanCommand::class)]
final class DeletePlanTest extends EngineTestCase
{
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
        $this->assertSame($task->id, $this->domain(TasksApi::class)->findOrFail($task->id)->id);
        $this->assertRaised(PlanDeleted::class);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansApi::class)->create(CreatePlanData::from([
            'title' => 'Ship it',
            'brief' => 'Release 6.',
        ]));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansApi::class)->createPhase($plan->id, CreatePhaseData::from([
            'title' => 'Build',
            'goal' => 'It runs.',
        ]));
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));
    }
}
