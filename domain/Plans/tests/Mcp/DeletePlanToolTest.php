<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Plans\Commands\CreatePhase\CreatePhaseCommand;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePhaseData;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\DeletePlanTool;
use Domain\Plans\Resources\PhaseResource;
use Domain\Plans\Resources\PlanResource;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Resources\TaskResource;

#[ToolTest(DeletePlanTool::class)]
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
