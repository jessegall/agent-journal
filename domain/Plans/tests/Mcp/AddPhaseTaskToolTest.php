<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Plans\Mcp\Tools\AddPhaseTaskTool;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AddPhaseTaskTool::class)]
final class AddPhaseTaskToolTest extends EngineTestCase
{
    use SeedsPlans;
    use SeedsTasks;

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
}
