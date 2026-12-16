<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\AddPhaseTaskTool;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[ToolTest(AddPhaseTaskTool::class)]
final class AddPhaseTaskToolTest extends EngineTestCase
{
    public function test_a_task_is_added(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();

        JournalServer::tool(AddPhaseTaskTool::class, ['plan' => $plan->id, 'phase' => $phase->id, 'task' => $task->id])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('plan_phase_tasks', ['phase_id' => $phase->id, 'task_id' => $task->id]);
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

    public function test_the_plan_and_the_task_are_named_by_their_numbers(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();

        JournalServer::tool(AddPhaseTaskTool::class, [
            'plan' => $plan->number,
            'phase' => $phase->id,
            'task' => $task->number,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('plan_phase_tasks', ['phase_id' => $phase->id, 'task_id' => $task->id]);
    }
}
