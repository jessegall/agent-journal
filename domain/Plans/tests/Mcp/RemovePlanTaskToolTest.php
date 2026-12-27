<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plans\Commands\AddPhaseTask\AddPhaseTaskCommand;
use Domain\Plans\Mcp\Tools\RemovePlanTaskTool;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemovePlanTaskTool::class)]
final class RemovePlanTaskToolTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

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
}
