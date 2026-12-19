<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\AddPhaseTaskTool;
use Domain\Plans\PlansApi;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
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

        JournalServer::tool(AddPhaseTaskTool::class, [
            'plan' => $plan->id,
            'phase' => $phase->id,
            'task' => $task->id,
        ])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('plan_phase_tasks', [
            'phase_id' => $phase->id,
            'task_id' => $task->id,
        ]);
    }

    private function plan(): PlanResource
    {
        $this->actor();

        return $this->domain(PlansApi::class)->create(title: 'Ship it', brief: new Some('Release 6.'));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansApi::class)->createPhase($plan->id, title: 'Build', goal: 'It runs.');
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(title: 'Fix the socket', brief: new Some('It drops.'));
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

        $this->assertDatabaseHas('plan_phase_tasks', [
            'phase_id' => $phase->id,
            'task_id' => $task->id,
        ]);
    }
}
