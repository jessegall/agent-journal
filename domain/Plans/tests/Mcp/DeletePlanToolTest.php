<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\PlansStore;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksStore;

#[Tests(DeletePlanTool::class)]
final class DeletePlanToolTest extends EngineTestCase
{
    public function test_the_plan_goes(): void
    {
        $plan = $this->plan();

        JournalServer::tool(DeletePlanTool::class, ['plan' => $plan->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
    }

    private function plan(): PlanResource
    {
        return $this->domain(PlansStore::class)->create($this->actor(), new CreatePlanData('Ship it', 'Release 6.'));
    }

    private function phaseOf(PlanResource $plan): PhaseResource
    {
        return $this->domain(PlansStore::class)->createPhase($this->actor(), $plan->id, new CreatePhaseData('Build', 'It runs.'));
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksStore::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
