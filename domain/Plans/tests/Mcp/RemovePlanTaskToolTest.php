<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\RemovePlanTaskTool;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;

#[ToolTest(RemovePlanTaskTool::class)]
final class RemovePlanTaskToolTest extends EngineTestCase
{
    public function test_a_task_is_removed(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->task();

        $this->dispatch(new AddPhaseTaskCommand($plan->id, $phase->id, $task->id));

        JournalServer::tool(RemovePlanTaskTool::class, [
            'plan' => $plan->id,
            'task' => $task->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseCount('plan_phase_tasks', 0);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it', brief: 'Release 6.')));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->dispatch(
            new CreatePhaseCommand($plan->id, CreatePhaseData::new(title: 'Build', goal: 'It runs.')),
        );
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: 'It drops.')));
    }
}
